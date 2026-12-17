<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use App\Modules\Service\Models\WorkOrder;

class NullStockReservationService implements StockReservationService
{
    public function reserveForWorkOrder(WorkOrder $wo): ReservationResult
    {
        return new ReservationResult(hasShortage: false);
    }

    public function releaseForWorkOrder(WorkOrder $wo): void
    {
        // No-op: null implementation does not reserve anything.
    }
}
