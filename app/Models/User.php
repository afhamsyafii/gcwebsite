<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Security\Rbac;
use Database\Factories\UserFactory;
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
            $result = parent::save($options);
            Rbac::invariant();

            return $result;
        });
    }

    public function delete()
    {
        return DB::transaction(function () {
            Rbac::lock();
            $result = parent::delete();
            Rbac::invariant();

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
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'rbac_managed' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->auth_version = Str::random(64);
        });
        static::updating(function (User $user) {
            if ($user->isDirty(['password', 'email', 'is_admin', 'is_active', 'rbac_managed'])) {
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
