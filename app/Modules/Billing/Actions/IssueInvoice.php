<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use App\Support\DomainError;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueInvoice
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function handle(array $input): Invoice
    {
        $user = $input['user'];
        $workOrderId = $input['work_order_id'];
        $discount = (int) ($input['discount'] ?? 0);

        $workOrder = WorkOrder::where('id', $workOrderId)
            ->where('branch_id', $user->branch_id)
            ->first();

        if (! $workOrder) {
            throw new DomainError('WO_TIDAK_DITEMUKAN', 'Work order tidak ditemukan.', 404);
        }

        if ($workOrder->status !== 'completed') {
            throw new DomainError('WO_BELUM_SELESAI', 'Invoice hanya dapat dibuat dari work order yang sudah selesai.', 409);
        }

        abort_unless($this->authorizer->can($user, 'invoice.create'), 403);

        $existingActive = Invoice::where('work_order_id', $workOrderId)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existingActive) {
            throw new DomainError('INVOICE_SUDAH_ADA', 'Work order sudah memiliki invoice aktif.', 409);
        }

        $items = WorkOrderItem::where('work_order_id', $workOrderId)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            throw new DomainError('WO_TANPA_ITEM', 'Work order tidak memiliki item yang dapat ditagih.', 422);
        }

        $branchId = $workOrder->branch_id;
        $settings = Settings::forBranch($branchId);
        $vatPercent = $settings->vatPercent();
        $discountThreshold = $settings->invoiceDiscountThreshold();

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += (int) $item->line_total;
        }

        $discountNeedsApproval = $discount > 0 && $discount > $discountThreshold && ! $user->hasRole('OWN');

        if ($discountNeedsApproval) {
            throw new DomainError(
                'DISKON_PERLU_PERSETUJUAN',
                'Diskon di atas ambang ('.Money::fromInt($discountThreshold)->format().') butuh persetujuan Owner.',
                402
            );
        }

        $taxableBase = $subtotal - $discount;
        $tax = Money::roundHalfUp(($taxableBase * $vatPercent) / 100.0)->amount;
        $total = $taxableBase + $tax;

        return DbContext::transaction(
            $user->id,
            'Membuat invoice dari WO '.$workOrder->wo_no,
            $input['ip'] ?? '',
            function () use ($workOrder, $items, $subtotal, $discount, $tax, $total, $branchId, $user) {
                $invoiceNo = DocumentNumber::next($branchId, 'INV');

                $invoice = Invoice::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'invoice_no' => $invoiceNo,
                    'work_order_id' => $workOrder->id,
                    'customer_id' => $workOrder->customer_id,
                    'status' => 'issued',
                    'issued_at' => now(),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $total,
                    'paid_amount' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($items as $item) {
                    InvoiceItem::create([
                        'id' => (string) Str::uuid(),
                        'invoice_id' => $invoice->id,
                        'work_order_item_id' => $item->id,
                        'description' => $item->description,
                        'qty' => $item->qty,
                        'unit_price' => (int) $item->unit_price,
                    ]);
                }

                $workOrder->update([
                    'status' => 'invoiced',
                    'updated_at' => now(),
                ]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => 'completed',
                    'to_status' => 'invoiced',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'Invoice terbit: '.$invoice->invoice_no,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $invoice;
            }
        );
    }
}
