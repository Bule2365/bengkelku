<?php

declare(strict_types=1);

namespace App\Modules\Service\Contracts;

use App\Modules\Service\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class DatabasePartUsageChecker implements PartUsageChecker
{
    public function unmetItems(WorkOrder $wo): array
    {
        $items = DB::table('work_order_items as i')
            ->select('i.id', 'i.qty')
            ->where('i.work_order_id', $wo->id)
            ->where('i.item_type', 'barang')
            ->leftJoinSub(
                DB::table('part_issues')
                    ->selectRaw('work_order_item_id, sum(qty) as issued_qty')
                    ->where('status', 'confirmed')
                    ->groupBy('work_order_item_id'),
                'iss',
                'iss.work_order_item_id',
                '=',
                'i.id'
            )
            ->get();

        $unmet = [];
        foreach ($items as $item) {
            $issued = (float) ($item->issued_qty ?? 0);
            if ((float) $item->qty > $issued) {
                $unmet[] = $item->id;
            }
        }

        return $unmet;
    }
}
