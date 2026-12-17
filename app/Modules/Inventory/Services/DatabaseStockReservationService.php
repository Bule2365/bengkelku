<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\ReservationResult;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseStockReservationService implements StockReservationService
{
    public function reserveForWorkOrder(WorkOrder $wo): ReservationResult
    {
        $shortages = [];
        $reservations = [];
        $branchId = $wo->branch_id;

        $items = WorkOrderItem::where('work_order_id', $wo->id)
            ->where('item_type', 'barang')
            ->get();

        foreach ($items as $item) {
            $needed = (float) $item->qty;

            // Kurangi dengan reservasi aktif dan pemakaian yang sudah dikonfirmasi
            $reservedQty = (float) DB::table('stock_reservations')
                ->where('work_order_item_id', $item->id)
                ->where('status', 'active')
                ->value('qty') ?? 0;

            $issuedQty = (float) DB::table('part_issues')
                ->where('work_order_item_id', $item->id)
                ->where('status', 'confirmed')
                ->value('qty') ?? 0;

            $sisaKebutuhan = $needed - $reservedQty - $issuedQty;

            if ($sisaKebutuhan <= 0) {
                continue;
            }

            // Lock baris sparepart untuk menghindari race condition
            $sparepart = Sparepart::where('id', $item->sparepart_id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->first();

            if (! $sparepart) {
                $shortages[] = [
                    'work_order_item_id' => $item->id,
                    'sparepart_id' => $item->sparepart_id,
                    'sku' => null,
                    'needed' => $sisaKebutuhan,
                    'available' => 0,
                ];

                continue;
            }

            $available = $this->available($item->sparepart_id);
            $reserveQty = min($sisaKebutuhan, $available);

            if ($reserveQty <= 0) {
                $shortages[] = [
                    'work_order_item_id' => $item->id,
                    'sparepart_id' => $item->sparepart_id,
                    'sku' => $sparepart->sku,
                    'needed' => $sisaKebutuhan,
                    'available' => 0,
                ];

                continue;
            }

            $existing = DB::table('stock_reservations')
                ->where('work_order_item_id', $item->id)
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
                    'sparepart_id' => $item->sparepart_id,
                    'work_order_item_id' => $item->id,
                    'qty' => $reserveQty,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $reservations[] = [
                'work_order_item_id' => $item->id,
                'sparepart_id' => $item->sparepart_id,
                'sku' => $sparepart->sku,
                'reserved' => $reserveQty,
            ];
        }

        $hasShortage = count($shortages) > 0;

        return new ReservationResult(
            hasShortage: $hasShortage,
            shortages: $shortages,
            reservations: $reservations
        );
    }

    public function releaseForWorkOrder(WorkOrder $wo): void
    {
        DB::table('stock_reservations')
            ->join('work_order_items', 'work_order_items.id', '=', 'stock_reservations.work_order_item_id')
            ->where('work_order_items.work_order_id', $wo->id)
            ->where('stock_reservations.status', 'active')
            ->update(['stock_reservations.status' => 'released', 'stock_reservations.updated_at' => now()]);
    }

    protected function available(string $sparepartId): float
    {
        $row = DB::table('v_stock_balance')
            ->where('sparepart_id', $sparepartId)
            ->first();

        return (float) ($row->available ?? 0);
    }
}
