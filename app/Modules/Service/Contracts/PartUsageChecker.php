<?php

declare(strict_types=1);

namespace App\Modules\Service\Contracts;

use App\Modules\Service\Models\WorkOrder;

interface PartUsageChecker
{
    /**
     * Daftar item WO yang masih belum tercatat pemakaian sparepartnya.
     * Kembalikan array work_order_item_id yang qty confirmed < qty item.
     */
    public function unmetItems(WorkOrder $wo): array;
}

class NullPartUsageChecker implements PartUsageChecker
{
    public function unmetItems(WorkOrder $wo): array
    {
        return [];
    }
}
