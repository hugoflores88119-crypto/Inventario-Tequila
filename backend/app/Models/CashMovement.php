<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'device_id',
        'type',
        'amount',
        'nota',
        'time',
        'occurred_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'occurred_at' => 'datetime',
    ];
}
