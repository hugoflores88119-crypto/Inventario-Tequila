<?php

namespace Database\Factories;

use App\Models\CashMovement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CashMovement>
 */
class CashMovementFactory extends Factory
{
    protected $model = CashMovement::class;

    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'device_id' => null,
            'type' => 'entrada',
            'amount' => 1000,
            'nota' => 'Venta',
            'time' => '10:00',
            'occurred_at' => now(),
        ];
    }
}
