<?php

namespace Database\Factories;

use App\Models\BulkTequila;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BulkTequila>
 */
class BulkTequilaFactory extends Factory
{
    protected $model = BulkTequila::class;

    public function definition(): array
    {
        return [
            'item_key' => 'blanco',
            'label' => 'Blanco',
            'liters' => 1000,
            'version' => 1,
        ];
    }
}
