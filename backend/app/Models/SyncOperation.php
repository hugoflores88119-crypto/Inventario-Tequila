<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncOperation extends Model
{
    protected $fillable = ['op_id', 'device_id', 'kind', 'response'];

    protected $casts = [
        'response' => 'array',
    ];
}
