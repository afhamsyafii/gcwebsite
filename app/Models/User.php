<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Security\Rbac;
use App\Security\Relations\HasGuardedRbacRelations;
use App\Support\SecureMail;
use Database\Factories\UserFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasGuardedRbacRelations;
    use HasRoles {
        assignRole as private packageAssignRole;
        syncRoles as private packageSyncRoles;
        removeRole as private packageRemoveRole;
    }

    protected $guard_name = 'web';

    public function assignRole(...$roles)
    {
        return $this->changeRoles('packageAssignRole', $roles);
    }

    public function syncRoles(...$roles)
    {
        return $this->changeRoles('packageSyncRoles', $roles);
    }

    public function removeRole(...$roles)
    {
        return $this->changeRoles('packageRemoveRole', $roles);
    }

    private function changeRoles(string $method, array $roles)
    {
        Rbac::assertMutation();

        return DB::transaction(function () use ($method, $roles) {
            Rbac::lock();
            if (! $this->exists) {
                throw ValidationException::withMessages(['roles' => 'Save an account before assigning roles.']);
            }
            $before = $this->roles()->where('name', 'Super Admin')->exists();
            $result = $this->$method(...$roles);
            $after = $this->roles()->where('name', 'Super Admin')->exists();
            if ($before !== $after && ! Rbac::$bootstrap) {
                throw ValidationException::withMessages(['roles' => 'Super Admin membership is CLI-only.']);
            }
            $this->forceFill(['rbac_managed' => true])->save();
            Rbac::invariant();

            return $result;
        });
    }

    public function save(array $options = [])
    {
        return DB::transaction(function () use ($options) {
            Rbac::lock();
            if ($this->exists && $this->isDirty(['password', 'email', 'is_admin', 'is_active', 'rbac_managed', 'suspended_at', 'pending_email', 'pending_email_expires_at'])) {
                $current = static::whereKey($this->getKey())->lockForUpdate()->first();
                if (! $current || ! hash_equals((string) $current->auth_version, (string) $this->getRawOriginal('auth_version'))) {
                    throw new AuthenticationException('Account changed. Sign in again.');
                }
            }
            if ($this->is_active && $this->suspended_at) {
                throw ValidationException::withMessages(['status' => 'Use the reviewed lifecycle action to clear suspension.']);
            }
            $result = parent::save($options);
            Rbac::invariant();

            return $result;
        });
    }

    public function delete()
    {
        return Rbac::mutate(function () {
            $current = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $before = ['roles' => $current->roles()->get(['roles.id', 'name'])->toArray(), 'cms_access' => $current->is_admin, 'active' => $current->is_active];
            Password::deleteToken($current);
            $result = parent::delete();
            Rbac::invariant();
            Rbac::audit('user.deleted', 'user:'.$this->id, $before);

            return $result;
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'file_path',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'auth_version',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pending_email_expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'rbac_managed' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getAccountStatusAttribute(): string
    {
        return $this->is_active ? 'Active' : ($this->suspended_at ? 'Suspended' : 'Inactive');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        SecureMail::check();
        $this->notify(new ResetPassword($token));
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->auth_version = Str::random(64);
        });
        // An address newly assigned to this account must not inherit an older account's broker token.
        static::created(fn (User $user) => Password::deleteToken($user));
        static::updated(function (User $user) {
            $fields = array_intersect(['email', 'password', 'is_admin', 'is_active', 'rbac_managed', 'suspended_at', 'pending_email', 'pending_email_expires_at'], array_keys($user->getChanges()));
            if ($fields) {
                Rbac::audit('user.security', 'user:'.$user->id, ['changed_fields' => array_values($fields), 'cms_access' => $user->is_admin, 'active' => $user->is_active, 'managed' => $user->rbac_managed]);
            }
        });
        static::updating(function (User $user) {
            if ($user->isDirty(['password', 'email', 'is_admin', 'is_active', 'rbac_managed', 'suspended_at', 'pending_email', 'pending_email_expires_at'])) {
                $user->auth_version = Str::random(64);
                $user->remember_token = Str::random(60);
                Password::deleteToken($user);
                if ($user->isDirty('email')) {
                    $old = clone $user;
                    $old->email = $user->getOriginal('email');
                    Password::deleteToken($old);
                }
            }
        });
    }
}
