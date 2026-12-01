<?php

namespace App\Services;

use App\Jobs\SendAccountMessage;
use App\Jobs\SendStaffInvitation;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class StaffInvitations
{
    private function operator(User $actor, string $version): User
    {
        $actor = Rbac::actor($actor, $version);
        foreach (['admin', 'users.create', 'users.update', 'roles.manage'] as $permission) {
            Gate::forUser($actor)->authorize($permission);
        }

        return $actor;
    }

    private function snapshot(User $actor, array $ids): array
    {
        $roles = Role::whereIn('id', $ids)->where('guard_name', 'web')->with('permissions')->get();
        abort_if($roles->contains('name', 'Super Admin'), 403);
        if (! count($ids) || $roles->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['role_ids' => 'Choose current permitted roles.']);
        }

        return $roles->map(function ($role) use ($actor) {
            $permissions = $role->permissions->pluck('name')->sort()->values()->all();
            foreach ($permissions as $permission) {
                abort_unless(Rbac::isSuper($actor) || Rbac::assigned($actor, $permission), 403);
            }

            return ['id' => $role->id, 'permissions' => $permissions];
        })->all();
    }

    private function issuerAfterReclamation(User $actor, string $email, ?int $exceptInvite = null): User
    {
        // operator() already validated the request-bound epoch under the mutex.
        // Only this known local cleanup may advance it before the final snapshot.
        app(EmailReservations::class)->releaseExpiredFor($actor, $email, $actor->id);
        app(UserAccounts::class)->assertEmailAvailable($email, null, $exceptInvite);

        return $this->operator($actor, (string) $actor->auth_version);
    }

    public function create(User $actor, string $version, array $data): StaffInvitation
    {
        return Rbac::mutate(function () use ($actor, $version, $data) {
            $actor = $this->operator($actor, $version);
            $email = Str::lower(trim($data['email']));
            $actor = $this->issuerAfterReclamation($actor, $email);
            $snapshot = $this->snapshot($actor, $data['role_ids']);
            $token = bin2hex(random_bytes(32));
            $invite = new StaffInvitation;
            $invite->forceFill(['uuid' => Str::uuid(), 'name' => $data['name'], 'email' => $email, 'issuer_id' => $actor->id, 'issuer_version' => hash('sha256', $actor->auth_version), 'role_snapshot' => $snapshot, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(48)])->save();
            Rbac::audit('invitation.created', 'invitation:'.$invite->id, ['role_ids' => array_column($snapshot, 'id'), 'expires_at' => $invite->expires_at->toIso8601String()], $actor->id);
            StaffMail::schedule(new SendStaffInvitation($invite->id, $token));

            return $invite;
        });
    }

    public function resend(User $actor, string $version, StaffInvitation $invite): void
    {
        Rbac::mutate(function () use ($actor, $version, $invite) {
            $actor = $this->operator($actor, $version);
            $invite = StaffInvitation::whereKey($invite->id)->lockForUpdate()->firstOrFail();
            abort_if($invite->accepted_at || $invite->revoked_at, 409, 'This invitation can no longer be resent.');
            $actor = $this->issuerAfterReclamation($actor, $invite->email, $invite->id);
            $snapshot = $this->snapshot($actor, array_column($invite->role_snapshot, 'id'));
            // Resend is an explicit review of the current role definitions.
            $token = bin2hex(random_bytes(32));
            $invite->forceFill(['issuer_id' => $actor->id, 'issuer_version' => hash('sha256', $actor->auth_version), 'role_snapshot' => $snapshot, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(48), 'expired_at' => null, 'last_sent_at' => null, 'delivery_failed_at' => null, 'resend_count' => $invite->resend_count + 1])->save();
            Rbac::audit('invitation.resent', 'invitation:'.$invite->id, ['role_ids' => array_column($snapshot, 'id')], $actor->id);
            StaffMail::schedule(new SendStaffInvitation($invite->id, $token, true));
        });
    }

    public function revoke(User $actor, string $version, StaffInvitation $invite): void
    {
        Rbac::mutate(function () use ($actor, $version, $invite) {
            $actor = $this->operator($actor, $version);
            $invite = StaffInvitation::whereKey($invite->id)->lockForUpdate()->firstOrFail();
            foreach ($invite->role_snapshot as $role) {
                foreach ($role['permissions'] as $permission) {
                    abort_unless(Rbac::isSuper($actor) || Rbac::assigned($actor, $permission), 403);
                }
            }
            abort_if($invite->accepted_at || $invite->revoked_at, 409);
            $invite->forceFill(['revoked_at' => now()])->save();
            Rbac::audit('invitation.revoked', 'invitation:'.$invite->id, [], $actor->id);
        });
    }

    public function accept(StaffInvitation $invite, #[\SensitiveParameter] string $token, string $email, #[\SensitiveParameter] string $password, ?string $captchaStamp = null): User
    {
        return Rbac::mutate(function () use ($invite, $token, $email, $password, $captchaStamp) {
            app(Recaptcha::class)->assertCurrent(CaptchaScope::StaffInvitation, $captchaStamp);
            $invite = StaffInvitation::whereKey($invite->id)->lockForUpdate()->firstOrFail();
            $invalid = fn () => ValidationException::withMessages(['invitation' => 'This invitation is unavailable. Ask your administrator for a new invitation.']);
            if (! $invite->pending() || ! hash_equals($invite->token_hash, hash('sha256', $token)) || ! hash_equals($invite->email, Str::lower(trim($email)))) {
                throw $invalid();
            }
            $issuer = User::whereKey($invite->issuer_id)->lockForUpdate()->first();
            if (! $issuer || ! hash_equals($invite->issuer_version, hash('sha256', $issuer->auth_version))) {
                throw $invalid();
            }
            foreach (['admin', 'users.create', 'users.update', 'roles.manage'] as $permission) {
                if (! Gate::forUser($issuer)->allows($permission)) {
                    throw $invalid();
                }
            }
            $ids = array_column($invite->role_snapshot, 'id');
            $current = $this->snapshot($issuer, $ids);
            $expected = collect($invite->role_snapshot)->keyBy('id')->sortKeys()->all();
            if (collect($current)->keyBy('id')->sortKeys()->all() !== $expected) {
                throw $invalid();
            }
            app(UserAccounts::class)->assertEmailAvailable($invite->email, null, $invite->id);
            $user = User::create(['name' => $invite->name, 'email' => $invite->email, 'password' => Hash::make($password)]);
            $user->forceFill(['email_verified_at' => now()])->save();
            app(RbacAdministration::class)->assign($issuer, $user, ['roles' => $ids, 'cms_access' => true, 'is_active' => true]);
            $invite->forceFill(['accepted_at' => now(), 'accepted_user_id' => $user->id])->save();
            Rbac::audit('invitation.accepted', 'user:'.$user->id, ['invitation_id' => $invite->id, 'role_ids' => $ids], $user->id);
            StaffMail::schedule(new SendAccountMessage($user->id, 'activated', hash('sha256', $user->fresh()->auth_version)));

            return $user->fresh();
        });
    }

    public function expire(): int
    {
        return Rbac::mutate(function () {
            $invitations = StaffInvitation::whereNull('accepted_at')->whereNull('revoked_at')->whereNull('expired_at')->where('expires_at', '<=', now())->lockForUpdate()->get();
            foreach ($invitations as $invite) {
                $invite->forceFill(['expired_at' => now()])->save();
                Rbac::audit('invitation.expired', 'invitation:'.$invite->id, ['issuer_id' => $invite->issuer_id]);
            }

            return $invitations->count();
        });
    }
}
