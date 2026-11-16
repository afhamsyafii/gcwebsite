<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class Notification extends Model
{
    protected $casts = ['is_read' => 'boolean'];

    protected $fillable = [
        'type',
        'title',
        'message',
        'link',
        'is_read',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $types = [];
        if (Gate::forUser($user)->allows('notifications.view')) {
            if (Gate::forUser($user)->allows('contacts.view')) {
                $types = ['contact', 'quote'];
            }
            if (Gate::forUser($user)->allows('applications.view')) {
                $types[] = 'job';
            }
        }

        return $query->whereIn('type', $types);
    }

    protected function link(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }
}
