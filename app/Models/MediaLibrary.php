<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MediaLibrary extends Model
{
    use HasFactory;

    protected $table = 'media_libraries';

    protected $fillable = [
        'file_name',
        'file_type',
        'url',
        'uploaded_by',
        'size',
        'alt_text',
    ];

    /**
     * Admin user who uploaded the media
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
