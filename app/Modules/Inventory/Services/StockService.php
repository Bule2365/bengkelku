<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\Sparepart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockService
{
    public function available(string $sparepartId): float
    {
        $row = DB::table('v_stock_balance')
            ->where('sparepart_id', $sparepartId)
            ->first();

        return (float) ($row->available ?? 0);
    }

    public function onHand(string $sparepartId): float
    {
        $row = DB::table('v_stock_balance')
            ->where('sparepart_id', $sparepartId)
            ->first();

        return (float) ($row->on_hand ?? 0);
    }

    public function reserved(string $sparepartId): float
    {
        $row = DB::table('v_stock_balance')
            ->where('sparepart_id', $sparepartId)
            ->first();

        return (float) ($row->reserved ?? 0);
    }

    public function belowMin(string $sparepartId): bool
    {
        $row = DB::table('v_stock_balance')
            ->where('sparepart_id', $sparepartId)
            ->first();

        return (bool) ($row->below_min ?? false);
    }

    public function reserve(string $sparepartId, float $qty, string $workOrderItemId, string $branchId, string $userId): void
    {
        if ($qty <= 0) {
            return;
        }

        $sparepart = Sparepart::where('id', $sparepartId)
            ->where('branch_id', $branchId)
            ->lockForUpdate()
            ->first();

        if (! $sparepart) {
            return;
        }

        $available = $this->available($sparepartId);
        $reserveQty = min($qty, $available);

        if ($reserveQty <= 0) {
            return;
        }

        $existing = DB::table('stock_reservations')
            ->where('work_order_item_id', $workOrderItemId)
            ->where('status', 'active')
            ->first();

        if ($existing) {
            $newQty = (float) $existing->qty + $reserveQty;
            DB::table('stock_reservations')
                ->where('id', $existing->id)
                ->update(['qty' => $newQty, 'updated_at' => now()]);
        } else {
            DB::table('stock_reservations')->insert([
                'id' => (string) Str::uuid(),
                'branch_id' => $branchId,
                'sparepart_id' => $sparepartId,
                'work_order_item_id' => $workOrderItemId,
                'qty' => $reserveQty,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function release(string $workOrderItemId, string $userId): void
    {
        DB::table('stock_reservations')
            ->where('work_order_item_id', $workOrderItemId)
            ->where('status', 'active')
            ->update(['status' => 'released', 'updated_at' => now()]);
    }

    public function consume(string $workOrderItemId, float $qty, string $userId): void
    {
        $reservation = DB::table('stock_reservations')
            ->where('work_order_item_id', $workOrderItemId)
            ->where('status', 'active')
            ->first();

        if (! $reservation) {
            return;
        }

        $currentQty = (float) $reservation->qty;
        $newQty = $currentQty - $qty;

        if ($newQty <= 0) {
            DB::table('stock_reservations')
                ->where('id', $reservation->id)
                ->update(['status' => 'consumed', 'updated_at' => now()]);
        } else {
            DB::table('stock_reservations')
                ->where('id', $reservation->id)
                ->update(['qty' => $newQty, 'updated_at' => now()]);
        }
    }
}
