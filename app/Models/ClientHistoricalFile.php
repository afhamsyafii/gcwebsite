<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ClientHistoricalFile extends Model
{
    protected $fillable = ['client_id', 'file_path', 'file_classification', 'file_sha256'];
}
