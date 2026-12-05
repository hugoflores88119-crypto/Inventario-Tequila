<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = ['line', 'item_key', 'label', 'value', 'version'];

    protected $casts = [
        'value' => 'integer',
        'version' => 'integer',
    ];
}
