<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkTequila extends Model
{
    use HasFactory;

    protected $fillable = ['item_key', 'label', 'liters', 'version'];

    protected $casts = [
        'liters' => 'integer',
        'version' => 'integer',
    ];
}
