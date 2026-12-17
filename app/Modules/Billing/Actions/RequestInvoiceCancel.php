<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Models\Invoice;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DomainError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RequestInvoiceCancel
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function handle(array $input): void
    {
        $user = $input['user'];
        $invoiceId = $input['invoice_id'];
        $reason = $input['reason'];

        abort_unless($this->authorizer->can($user, 'invoice.create'), 403);

        if (empty($reason)) {
            throw new DomainError('ALASAN_WAJIB', 'Alasan wajib diisi untuk aksi ini.', 422);
        }

        $invoice = Invoice::where('id', $invoiceId)
            ->where('branch_id', $user->branch_id)
            ->first();

        if (! $invoice) {
            throw new DomainError('INVOICE_TIDAK_DITEMUKAN', 'Invoice tidak ditemukan.', 404);
        }

        if ($invoice->status === 'cancelled') {
            throw new DomainError('INVOICE_BATAL', 'Invoice sudah dibatalkan.', 409);
        }

        if ($invoice->paid_amount > 0) {
            throw new DomainError('PEMBAYARAN_MASIH_ADA', 'Batalkan (void) pembayaran terlebih dahulu sebelum membatalkan invoice.', 409);
        }

        DbContext::transaction(
            $user->id,
            'Mengajukan pembatalan invoice '.$invoice->invoice_no,
            $input['ip'] ?? '',
            function () use ($invoice, $reason, $user) {
                DB::table('approval_requests')->insert([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $invoice->branch_id,
                    'request_type' => 'invoice_cancel',
                    'entity_type' => 'invoices',
                    'entity_id' => $invoice->id,
                    'payload' => json_encode([]),
                    'reason' => $reason,
                    'status' => 'pending',
                    'requested_by' => $user->id,
                    'decided_by' => null,
                    'decided_at' => null,
                    'decision_note' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );
    }
}
