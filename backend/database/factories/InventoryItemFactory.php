<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'line' => 'casa_tovar',
            'item_key' => 'botella',
            'label' => 'Botella',
            'value' => 100,
            'version' => 1,
        ];
    }
}
