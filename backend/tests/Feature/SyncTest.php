<?php

namespace Tests\Feature;

use App\Models\BulkTequila;
use App\Models\CashMovement;
use App\Models\InventoryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    private function device(): array
    {
        return ['uuid' => (string) Str::uuid(), 'name' => 'Tablet de prueba'];
    }

    private function operation(array $overrides = []): array
    {
        return array_merge([
            'op_id' => (string) Str::uuid(),
        ], $overrides);
    }

    public function test_inventory_delta_is_applied_and_versioned(): void
    {
        $item = InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'botella', 'value' => 10]);

        $op = $this->operation([
            'kind' => 'inventory_delta',
            'line' => 'casa_tovar',
            'item_key' => 'botella',
            'delta' => 3,
        ]);

        $response = $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [$op],
        ]);

        $response->assertOk()
            ->assertJsonPath('results.0.status', 'applied')
            ->assertJsonPath('results.0.value', 13)
            ->assertJsonPath('results.0.version', 2);

        $this->assertDatabaseHas('inventory_items', [
            'line' => 'casa_tovar',
            'item_key' => 'botella',
            'value' => 13,
            'version' => 2,
        ]);
        $this->assertDatabaseHas('sync_operations', ['op_id' => $op['op_id']]);
    }

    public function test_duplicate_operation_is_not_applied_twice(): void
    {
        InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'botella', 'value' => 10]);

        $op = $this->operation([
            'kind' => 'inventory_delta',
            'line' => 'casa_tovar',
            'item_key' => 'botella',
            'delta' => 1,
        ]);

        $body = ['device' => $this->device(), 'operations' => [$op]];

        $this->postJson('/api/sync/push', $body)->assertOk();
        $this->postJson('/api/sync/push', $body)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(11, InventoryItem::first()->value);
    }

    public function test_inventory_set_is_sent_as_a_delta_against_base_value(): void
    {
        InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'tapon', 'value' => 10]);
        // Otro dispositivo agregó 5 antes de que llegara este cambio.
        InventoryItem::where('item_key', 'tapon')->update(['value' => 15]);

        $op = $this->operation([
            'kind' => 'inventory_set',
            'line' => 'casa_tovar',
            'item_key' => 'tapon',
            'value' => 12,
            'base_value' => 10,
        ]);

        $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [$op],
        ])->assertOk()->assertJsonPath('results.0.value', 17);
    }

    public function test_bulk_liters_can_be_adjusted_offline(): void
    {
        BulkTequila::factory()->create(['item_key' => 'blanco', 'liters' => 1000]);

        $op = $this->operation([
            'kind' => 'bulk_delta',
            'item_key' => 'blanco',
            'delta_liters' => -250,
        ]);

        $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [$op],
        ])->assertOk()->assertJsonPath('results.0.liters', 750);
    }

    public function test_cash_movement_is_created_once_even_if_retried(): void
    {
        $clientUuid = (string) Str::uuid();
        $payload = [
            'client_uuid' => $clientUuid,
            'type' => 'entrada',
            'amount' => 1500,
            'nota' => 'Venta directa',
            'time' => '10:30',
            'occurred_at' => now()->toIso8601String(),
        ];

        $op = $this->operation([
            'kind' => 'cash_create',
            'payload' => $payload,
        ]);

        $this->postJson('/api/sync/push', ['device' => $this->device(), 'operations' => [$op]])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'applied');

        // Reintento con el mismo client_uuid pero distinto op_id.
        $retry = $this->operation(['kind' => 'cash_create', 'payload' => $payload]);
        $this->postJson('/api/sync/push', ['device' => $this->device(), 'operations' => [$retry]])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, CashMovement::count());
    }

    public function test_pull_returns_catalog_and_only_new_movements(): void
    {
        InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'botella', 'value' => 7]);
        BulkTequila::factory()->create(['item_key' => 'blanco', 'liters' => 100]);
        $first = CashMovement::factory()->create();
        $second = CashMovement::factory()->create();

        $this->getJson('/api/sync/pull?after_movement='.$first->id)
            ->assertOk()
            ->assertJsonCount(1, 'inventory')
            ->assertJsonCount(1, 'bulk')
            ->assertJsonCount(1, 'movements')
            ->assertJsonPath('movements.0.id', $second->id)
            ->assertJsonPath('latest_movement_id', $second->id);
    }

    public function test_invalid_operation_does_not_break_the_batch(): void
    {
        InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'botella', 'value' => 1]);

        $bad = $this->operation(['kind' => 'inventory_delta', 'line' => 'otra', 'item_key' => 'botella', 'delta' => 1]);
        $good = $this->operation(['kind' => 'inventory_delta', 'line' => 'casa_tovar', 'item_key' => 'botella', 'delta' => 2]);

        $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [$bad, $good],
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'error')
            ->assertJsonPath('results.1.status', 'applied');

        $this->assertSame(3, InventoryItem::first()->value);
    }

    public function test_api_key_is_required_when_configured(): void
    {
        config(['services.api.key' => 'secreto']);

        $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [],
        ])->assertUnauthorized();

        $this->postJson('/api/sync/push', [
            'device' => $this->device(),
            'operations' => [],
        ], ['X-Api-Key' => 'secreto'])->assertOk();
    }

    public function test_shift_close_archives_without_deleting_movements(): void
    {
        InventoryItem::factory()->create(['line' => 'casa_tovar', 'item_key' => 'botella', 'value' => 10]);
        CashMovement::factory()->count(2)->create();

        $closedAt = now()->subMinutes(5)->toIso8601String();

        $ops = [
            $this->operation(['kind' => 'inventory_reset', 'line' => 'casa_tovar']),
            $this->operation(['kind' => 'shift_close', 'closed_at' => $closedAt]),
        ];

        $this->postJson('/api/sync/push', ['device' => $this->device(), 'operations' => $ops])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'applied')
            ->assertJsonPath('results.1.status', 'applied');

        $this->assertSame(0, InventoryItem::first()->value);
        $this->assertSame(2, CashMovement::count());
        $this->assertDatabaseCount('shifts', 1);

        $this->getJson('/api/sync/pull')
            ->assertOk()
            ->assertJsonPath('shift_closed_at', $closedAt);
    }
}
