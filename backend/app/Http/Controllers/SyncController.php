<?php

namespace App\Http\Controllers;

use App\Models\BulkTequila;
use App\Models\CashMovement;
use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\Shift;
use App\Models\SyncOperation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SyncController extends Controller
{
    private const LINES = ['casa_tovar', 'capitan_bara'];

    private const MAX_UNITS = 99999;

    private const MAX_LITERS = 10000000;

    /**
     * Recibe un lote de operaciones generadas offline y las aplica de forma
     * idempotente. Cada operación se procesa en su propia transacción.
     */
    public function push(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device.uuid' => ['required', 'uuid'],
            'device.name' => ['nullable', 'string', 'max:100'],
            'operations' => ['present', 'array', 'max:300'],
        ]);

        // Las operaciones se leen del request original: validated() descarta
        // las claves anidadas que no se declaren aquí, y cada tipo de
        // operación valida sus propios campos en processOperation().
        $operations = $request->input('operations', []);

        $device = Device::updateOrCreate(
            ['uuid' => $data['device']['uuid']],
            [
                'name' => $data['device']['name'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        $results = [];
        foreach ($operations as $operation) {
            $results[] = $this->processOperation($device, $operation);
        }

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'results' => $results,
        ]);
    }

    /**
     * Devuelve el catálogo completo (es pequeño) y los movimientos nuevos.
     */
    public function pull(Request $request): JsonResponse
    {
        $data = $request->validate([
            'after_movement' => ['nullable', 'integer', 'min:0'],
        ]);

        $after = (int) ($data['after_movement'] ?? 0);

        $movements = CashMovement::query()
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(1000)
            ->get();

        $inventory = InventoryItem::query()
            ->orderBy('line')
            ->orderBy('item_key')
            ->get()
            ->map(fn (InventoryItem $item) => [
                'line' => $item->line,
                'item_key' => $item->item_key,
                'label' => $item->label,
                'value' => $item->value,
                'version' => $item->version,
                'updated_at' => $item->updated_at?->toIso8601String(),
            ]);

        $bulk = BulkTequila::query()
            ->orderBy('item_key')
            ->get()
            ->map(fn (BulkTequila $item) => [
                'item_key' => $item->item_key,
                'label' => $item->label,
                'liters' => $item->liters,
                'version' => $item->version,
                'updated_at' => $item->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'inventory' => $inventory,
            'bulk' => $bulk,
            'movements' => $movements->map(fn (CashMovement $movement) => [
                'id' => $movement->id,
                'client_uuid' => $movement->client_uuid,
                'type' => $movement->type,
                'amount' => $movement->amount,
                'nota' => $movement->nota,
                'time' => $movement->time,
                'occurred_at' => $movement->occurred_at?->toIso8601String(),
            ]),
            'latest_movement_id' => $movements->last()?->id ?? $after,
            'shift_closed_at' => Shift::query()->orderByDesc('closed_at')->first()?->closed_at?->toIso8601String(),
        ]);
    }

    public function health(): JsonResponse
    {
        $database = 'ok';

        try {
            DB::select('select 1');
        } catch (Throwable) {
            $database = 'error';
        }

        return response()->json([
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'database' => $database,
            'time' => now()->toIso8601String(),
        ]);
    }

    private function processOperation(Device $device, mixed $operation): array
    {
        if (! is_array($operation)) {
            return ['op_id' => null, 'status' => 'error', 'message' => 'Operación inválida'];
        }

        $header = Validator::make($operation, [
            'op_id' => ['required', 'uuid'],
            'kind' => ['required', 'string', 'max:40'],
        ]);

        if ($header->fails()) {
            return [
                'op_id' => $operation['op_id'] ?? null,
                'status' => 'error',
                'message' => $header->errors()->first(),
            ];
        }

        $opId = $operation['op_id'];

        try {
            if (SyncOperation::where('op_id', $opId)->exists()) {
                return ['op_id' => $opId, 'status' => 'duplicate'];
            }

            $result = match ($operation['kind']) {
                'inventory_delta' => $this->inventoryDelta($operation),
                'inventory_set' => $this->inventorySet($operation),
                'inventory_reset' => $this->inventoryReset($operation),
                'bulk_delta' => $this->bulkDelta($operation),
                'bulk_set' => $this->bulkSet($operation),
                'cash_create' => $this->cashCreate($device, $operation),
                'shift_close' => $this->shiftClose($device, $operation),
                default => ['status' => 'error', 'message' => 'Tipo de operación desconocido'],
            };

            if (($result['status'] ?? 'error') !== 'error') {
                SyncOperation::create([
                    'op_id' => $opId,
                    'device_id' => $device->uuid,
                    'kind' => $operation['kind'],
                    'response' => $result,
                ]);
            }

            return ['op_id' => $opId] + $result;
        } catch (ValidationException $exception) {
            return [
                'op_id' => $opId,
                'status' => 'error',
                'message' => $exception->validator->errors()->first(),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'op_id' => $opId,
                'status' => 'error',
                'message' => 'No se pudo aplicar la operación',
            ];
        }
    }

    private function inventoryDelta(array $operation): array
    {
        $data = Validator::make($operation, [
            'line' => ['required', Rule::in(self::LINES)],
            'item_key' => ['required', 'string', 'max:50'],
            'delta' => ['required', 'integer', 'between:-99999,99999'],
        ])->validate();

        return $this->applyInventoryChange($data['line'], $data['item_key'], $data['delta']);
    }

    /**
     * Los valores escritos a mano se envían como delta contra el último valor
     * conocido (base_value). Así dos dispositivos nunca se pisan: el servidor
     * suma la diferencia de forma atómica.
     */
    private function inventorySet(array $operation): array
    {
        $data = Validator::make($operation, [
            'line' => ['required', Rule::in(self::LINES)],
            'item_key' => ['required', 'string', 'max:50'],
            'value' => ['required', 'integer', 'between:0,99999'],
            'base_value' => ['required', 'integer', 'between:0,99999'],
        ])->validate();

        return $this->applyInventoryChange(
            $data['line'],
            $data['item_key'],
            $data['value'] - $data['base_value']
        );
    }

    private function inventoryReset(array $operation): array
    {
        $data = Validator::make($operation, [
            'line' => ['required', Rule::in(self::LINES)],
        ])->validate();

        DB::transaction(function () use ($data) {
            InventoryItem::where('line', $data['line'])
                ->update([
                    'value' => 0,
                    'version' => DB::raw('version + 1'),
                    'updated_at' => now(),
                ]);
        });

        return ['status' => 'applied'];
    }

    private function bulkDelta(array $operation): array
    {
        $data = Validator::make($operation, [
            'item_key' => ['required', 'string', 'max:50'],
            'delta_liters' => ['required', 'integer', 'between:-1000000,1000000'],
        ])->validate();

        return $this->applyBulkChange($data['item_key'], $data['delta_liters']);
    }

    private function bulkSet(array $operation): array
    {
        $data = Validator::make($operation, [
            'item_key' => ['required', 'string', 'max:50'],
            'liters' => ['required', 'integer', 'between:0,10000000'],
            'base_liters' => ['required', 'integer', 'between:0,10000000'],
        ])->validate();

        return $this->applyBulkChange($data['item_key'], $data['liters'] - $data['base_liters']);
    }

    private function cashCreate(Device $device, array $operation): array
    {
        $data = Validator::make($operation, [
            'payload.client_uuid' => ['required', 'uuid'],
            'payload.type' => ['required', Rule::in(['entrada', 'salida'])],
            'payload.amount' => ['required', 'integer', 'between:1,10000000'],
            'payload.nota' => ['nullable', 'string', 'max:255'],
            'payload.time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'payload.occurred_at' => ['nullable', 'date'],
        ])->validate();

        $payload = $data['payload'];

        $existing = CashMovement::where('client_uuid', $payload['client_uuid'])->first();
        if ($existing) {
            return ['status' => 'duplicate', 'server_id' => $existing->id];
        }

        $movement = CashMovement::create([
            'client_uuid' => $payload['client_uuid'],
            'device_id' => $device->uuid,
            'type' => $payload['type'],
            'amount' => $payload['amount'],
            'nota' => $payload['nota'] ?? '',
            'time' => $payload['time'],
            'occurred_at' => isset($payload['occurred_at'])
                ? Carbon::parse($payload['occurred_at'])
                : now(),
        ]);

        return ['status' => 'applied', 'server_id' => $movement->id];
    }

    /**
     * Cierra el turno de caja. No borra movimientos: guarda una marca de
     * tiempo para que cada dispositivo muestre solo lo del turno actual.
     */
    private function shiftClose(Device $device, array $operation): array
    {
        $data = Validator::make($operation, [
            'closed_at' => ['nullable', 'date'],
        ])->validate();

        $closedAt = isset($data['closed_at'])
            ? Carbon::parse($data['closed_at'])
            : now();

        $shift = Shift::create([
            'uuid' => (string) Str::uuid(),
            'device_id' => $device->uuid,
            'closed_at' => $closedAt,
        ]);

        return [
            'status' => 'applied',
            'shift_id' => $shift->id,
            'shift_closed_at' => $shift->closed_at->toIso8601String(),
        ];
    }

    private function applyInventoryChange(string $line, string $itemKey, int $delta): array
    {
        return DB::transaction(function () use ($line, $itemKey, $delta) {
            $item = InventoryItem::where('line', $line)
                ->where('item_key', $itemKey)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return ['status' => 'error', 'message' => 'Insumo no encontrado'];
            }

            $item->value = max(0, min(self::MAX_UNITS, $item->value + $delta));
            $item->version++;
            $item->save();

            return ['status' => 'applied', 'value' => $item->value, 'version' => $item->version];
        });
    }

    private function applyBulkChange(string $itemKey, int $delta): array
    {
        return DB::transaction(function () use ($itemKey, $delta) {
            $item = BulkTequila::where('item_key', $itemKey)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return ['status' => 'error', 'message' => 'Tequila no encontrado'];
            }

            $item->liters = max(0, min(self::MAX_LITERS, $item->liters + $delta));
            $item->version++;
            $item->save();

            return ['status' => 'applied', 'liters' => $item->liters, 'version' => $item->version];
        });
    }
}
