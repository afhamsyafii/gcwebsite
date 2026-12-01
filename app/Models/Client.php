<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    public const PRIVATE_FILE = 'private';

    public const PUBLIC_BRANDING = 'public_branding';

    protected $table = 'clients';

    protected $fillable = ['client_name', 'file_path'];
}
