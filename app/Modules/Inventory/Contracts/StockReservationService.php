<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use App\Modules\Service\Models\WorkOrder;

interface StockReservationService
{
    public function reserveForWorkOrder(WorkOrder $wo): ReservationResult;

    public function releaseForWorkOrder(WorkOrder $wo): void;
}

class ReservationResult
{
    public function __construct(
        public bool $hasShortage,
        public array $shortages = [],
        public array $reservations = []
    ) {}
}
