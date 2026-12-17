<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use Illuminate\Support\Facades\DB;

class InvoiceStatusForWorkOrder
{
    public function status(string $workOrderId): ?string
    {
        return DB::table('invoices')
            ->where('work_order_id', $workOrderId)
            ->where('status', '<>', 'cancelled')
            ->orderBy('issued_at', 'desc')
            ->value('status');
    }
}
