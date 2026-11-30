<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CorporateProfile extends Model
{
    public const KEY = 'corporate';

    public const IMAGE_FIELDS = ['hero', 'introduction', 'team', 'careers'];

    protected $primaryKey = 'profile_key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = ['profile_key'];

    protected $attributes = ['values' => '[]', 'milestones' => '[]', 'show_video' => false];

    protected $casts = ['values' => 'array', 'milestones' => 'array', 'show_video' => 'boolean'];

    public static function current(): self
    {
        return self::find(self::KEY) ?? new self;
    }
}
