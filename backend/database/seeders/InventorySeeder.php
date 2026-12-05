<?php

namespace Database\Seeders;

use App\Models\BulkTequila;
use App\Models\InventoryItem;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Catálogo inicial del diseño. Usa firstOrCreate para no sobrescribir
     * conteos reales cuando se vuelve a desplegar.
     */
    public function run(): void
    {
        $supplies = [
            'casa_tovar' => [
                ['frente', 'Frente', 0],
                ['espalda', 'Espalda', 0],
                ['cuello', 'Cuello', 0],
                ['pies', 'Pies', 0],
                ['botella', 'Botella', 0],
                ['tapon', 'Tapón', 0],
                ['garrafon-1lt', 'Garrafón 1 lt', 0],
                ['garrafon-5lt', 'Garrafón 5 lt', 0],
            ],
            'capitan_bara' => [
                ['frente', 'Frente', 0],
                ['espalda', 'Espalda', 0],
                ['cuello', 'Cuello', 0],
                ['pies', 'Pies', 0],
                ['botella', 'Botella', 0],
                ['tapon', 'Tapón', 0],
                ['garrafon-1lt', 'Garrafón 1 lt', 0],
                ['garrafon-5lt', 'Garrafón 5 lt', 0],
            ],
        ];

        foreach ($supplies as $line => $items) {
            foreach ($items as [$key, $label, $value]) {
                InventoryItem::firstOrCreate(
                    ['line' => $line, 'item_key' => $key],
                    ['label' => $label, 'value' => $value, 'version' => 1]
                );
            }
        }

        $bulk = [
            ['blanco', 'Blanco', 0],
            ['rosado', 'Rosado', 0],
            ['reposado', 'Reposado', 0],
            ['anejo', 'Añejo', 0],
        ];

        foreach ($bulk as [$key, $label, $liters]) {
            BulkTequila::firstOrCreate(
                ['item_key' => $key],
                ['label' => $label, 'liters' => $liters, 'version' => 1]
            );
        }
    }
}
