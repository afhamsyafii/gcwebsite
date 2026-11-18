<?php

namespace App\Services;

use App\Jobs\SendAccountMessage;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UserAccounts
{
    public function create(User $actor, string $version, array $data, ?UploadedFile $avatar = null): User
    {
        $data['password'] = Hash::make($data['password']);
        $newPath = null;
        try {
            return Rbac::mutate(function () use ($actor, $version, $data, $avatar, &$newPath) {
                $actor = Rbac::actor($actor, $version);
                Gate::forUser($actor)->authorize('users.create');
                $data['email'] = Str::lower(trim($data['email']));
                app(EmailReservations::class)->releaseExpiredFor($actor, $data['email'], $actor->id);
                $this->assertEmailAvailable($data['email']);
                $actor = Rbac::actor($actor, (string) $actor->auth_version);
                Gate::forUser($actor)->authorize('users.create');
                $roleIds = $data['role_ids'] ?? null;
                $data = Arr::only($data, ['name', 'email', 'phone', 'password']);
                if ($avatar) {
                    $newPath = $avatar->store('profile_images', 'public');
                    if (! $newPath || ! Storage::disk('public')->exists($newPath)) {
                        throw new RuntimeException('Avatar storage failed.');
                    }
                    $data['file_path'] = $newPath;
                }
                $user = User::create($data)->refresh();
                if ($roleIds !== null) {
                    app(RbacAdministration::class)->assign($actor, $user, ['roles' => $roleIds, 'cms_access' => count($roleIds) > 0, 'is_active' => $user->is_active]);
                    $user->refresh();
                }
                Rbac::audit('user.created', 'user:'.$user->id, ['cms_access' => $user->is_admin, 'active' => $user->is_active], $actor->id);

                return $user;
            });
        } catch (Throwable $e) {
            $this->cleanup($newPath);
            throw $e;
        }
    }

    public function update(User $actor, User $target, string $version, array $data, ?UploadedFile $avatar = null): User
    {
        return $this->persist($actor, $target, $version, $data, $avatar);
    }

    public function profile(User $actor, string $version, array $data, ?UploadedFile $avatar): User
    {
        return $this->persist($actor, $actor, $version, $data, $avatar, true);
    }

    private function persist(User $actor, User $target, string $version, array $data, ?UploadedFile $avatar, bool $self = false): User
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        $newPath = null;
        $oldPath = null;
        try {
            $saved = Rbac::mutate(function () use ($actor, $target, $version, $data, $avatar, $self, &$newPath, &$oldPath) {
                $actor = Rbac::actor($actor, $version);
                $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
                if (! $self) {
                    Gate::forUser($actor)->authorize('update', $target);
                }
                $before = $target->only(['name', 'email', 'phone']);
                $oldPath = $target->file_path;
                $roleIds = $data['role_ids'] ?? null;
                $removePhoto = (bool) ($data['remove_photo'] ?? false);
                $data = Arr::only($data, ['name', 'email', 'phone', 'password']);
                if (isset($data['email'])) {
                    $data['email'] = Str::lower(trim($data['email']));
                    if ($data['email'] !== $target->email) {
                        if ($actor->id !== $target->id) {
                            app(EmailReservations::class)->releaseExpiredFor($actor, $data['email'], $actor->id);
                            $actor = Rbac::actor($actor, (string) $actor->auth_version);
                            Gate::forUser($actor)->authorize('update', $target);
                        }
                        app(EmailReservations::class)->stage($target, $data['email']);
                        unset($data['email']);
                    } elseif ($target->pending_email !== null) {
                        app(EmailReservations::class)->clear($target, 'user.email_reservation_cancelled', $actor->id);
                    }
                }
                if ($removePhoto && ! $avatar) {
                    $data['file_path'] = null;
                }

                if ($avatar) {
                    $newPath = $avatar->store('profile_images', 'public');
                    if (! $newPath || ! Storage::disk('public')->exists($newPath)) {
                        throw new RuntimeException('Avatar storage failed.');
                    }
                    $data['file_path'] = $newPath;
                }
                $target->fill($data);
                $emailRequested = $target->pending_email !== null && $target->isDirty(['pending_email', 'pending_email_expires_at']);
                $target->save();
                if ($roleIds !== null) {
                    abort_if($self, 403);
                    app(RbacAdministration::class)->assign($actor, $target, ['roles' => $roleIds, 'cms_access' => count($roleIds) > 0, 'is_active' => $target->is_active]);
                    $target->refresh();
                }
                if ($emailRequested) {
                    StaffMail::schedule(new SendAccountMessage($target->id, 'verify-email', hash('sha256', $target->auth_version)));
                }
                Rbac::audit('user.updated', 'user:'.$target->id, ['changed_fields' => array_values(array_diff(array_keys($data), ['file_path'])), 'before' => $before, 'after' => $target->only(['name', 'email', 'phone']), 'email_confirmation_pending' => $target->pending_email !== null, 'avatar_changed' => $avatar !== null || $removePhoto], $actor->id);
                if (($newPath || $removePhoto) && $oldPath !== $target->file_path) {
                    DB::afterCommit(fn () => $this->cleanup($oldPath));
                }

                return $target;
            });
        } catch (Throwable $e) {
            $this->cleanup($newPath);
            throw $e;
        }

        return $saved;
    }

    public function delete(User $actor, User $target, string $version): void
    {
        Rbac::mutate(function () use ($actor, $target, $version) {
            $actor = Rbac::actor($actor, $version);
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('delete', $target);
            $path = $target->file_path;
            $target->delete();

            DB::afterCommit(fn () => $this->cleanup($path));
        });
    }

    public function assertEmailAvailable(string $email, ?int $exceptUser = null, ?int $exceptInvite = null): void
    {
        Rbac::assertMutation();
        app(EmailReservations::class)->expire($email, $exceptUser);
        $users = User::where(fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email])->orWhereRaw('LOWER(pending_email) = ?', [$email]))->when($exceptUser, fn ($q) => $q->whereKeyNot($exceptUser))->exists();
        $invites = StaffInvitation::where('email', $email)->whereNull('accepted_at')->whereNull('revoked_at')->whereNull('expired_at')->where('expires_at', '>', now())->when($exceptInvite, fn ($q) => $q->whereKeyNot($exceptInvite))->exists();
        if ($users || $invites) {
            throw ValidationException::withMessages(['email' => 'This address is already in use or reserved.']);
        }
    }

    private function cleanup(?string $path): void
    {
        if (! $path || in_array(basename($path), ['.', '..'], true) || ! preg_match('#^profile_images/[a-zA-Z0-9._-]+$#D', $path)) {
            return;
        }
        try {
            if (User::where('file_path', $path)->exists()) {
                return;
            }
            if (! Storage::disk('public')->delete($path)) {
                report(new RuntimeException('Avatar cleanup requires retry.'));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
