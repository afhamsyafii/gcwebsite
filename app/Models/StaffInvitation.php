<?php

namespace App\Models;

use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;

class StaffInvitation extends Model
{
    protected $guarded = ['*'];

    protected $hidden = ['token_hash', 'issuer_version', 'role_snapshot'];

    public function save(array $options = [])
    {
        Rbac::assertMutation();

        return parent::save($options);
    }

    public function delete()
    {
        throw new \RuntimeException('Preserve invitation history.');
    }

    public function acceptedUser()
    {
        return $this->belongsTo(User::class, 'accepted_user_id');
    }

    protected function casts(): array
    {
        return ['role_snapshot' => 'array', 'expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime', 'expired_at' => 'datetime', 'last_sent_at' => 'datetime', 'delivery_failed_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getStatusAttribute(): string
    {
        return $this->accepted_at ? 'Accepted' : ($this->revoked_at ? 'Revoked' : (($this->expired_at || $this->expires_at->isPast()) ? 'Expired' : 'Pending'));
    }

    public function pending(): bool
    {
        return $this->status === 'Pending';
    }
}
