<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    public const PRIVATE_FILE = 'private';

    public const HIDDEN_BRANDING = 'hidden_branding';

    public const PUBLIC_BRANDING = 'public_branding';

    public function hasProcessedLogo(): bool
    {
        return in_array($this->file_classification, [self::HIDDEN_BRANDING, self::PUBLIC_BRANDING], true);
    }

    protected $table = 'clients';

    protected $fillable = ['client_name', 'file_path'];
}
