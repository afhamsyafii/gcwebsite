<?php

namespace App\Services;

use App\Models\User;
use App\Security\Rbac;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
                if ($avatar) {
                    $newPath = $avatar->store('profile_images', 'public');
                    if (! $newPath || ! Storage::disk('public')->exists($newPath)) {
                        throw new RuntimeException('Avatar storage failed.');
                    }
                    $data['file_path'] = $newPath;
                }
                $user = User::create($data)->refresh();
                Rbac::audit('user.created', 'user:'.$user->id, ['cms_access' => $user->is_admin, 'active' => $user->is_active]);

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
                $oldPath = $target->file_path;
                if ($avatar) {
                    $newPath = $avatar->store('profile_images', 'public');
                    if (! $newPath || ! Storage::disk('public')->exists($newPath)) {
                        throw new RuntimeException('Avatar storage failed.');
                    }
                    $data['file_path'] = $newPath;
                }
                $target->fill($data);
                if ($self && $target->isDirty('email')) {
                    $target->email_verified_at = null;
                }
                $target->save();
                Rbac::audit('user.updated', 'user:'.$target->id, ['changed_fields' => array_values(array_diff(array_keys($data), ['file_path'])), 'avatar_changed' => $avatar !== null]);
                if ($newPath && $oldPath !== $newPath) {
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

    private function cleanup(?string $path): void
    {
        if (! $path || ! preg_match('#^profile_images/[a-zA-Z0-9._-]+$#D', $path)) {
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
