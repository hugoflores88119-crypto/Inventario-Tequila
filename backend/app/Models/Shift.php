<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = ['uuid', 'device_id', 'closed_at'];

    protected $casts = [
        'closed_at' => 'datetime',
    ];
}
