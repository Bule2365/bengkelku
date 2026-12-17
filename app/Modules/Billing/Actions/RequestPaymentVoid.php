<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DomainError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RequestPaymentVoid
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function handle(array $input): void
    {
        $user = $input['user'];
        $paymentId = $input['payment_id'];
        $reason = $input['reason'];

        abort_unless($this->authorizer->can($user, 'payment.create'), 403);

        if (empty($reason)) {
            throw new DomainError('ALASAN_WAJIB', 'Alasan wajib diisi untuk aksi ini.', 422);
        }

        $payment = Payment::where('id', $paymentId)
            ->where('branch_id', $user->branch_id)
            ->first();

        if (! $payment) {
            throw new DomainError('PEMBAYARAN_TIDAK_DITEMUKAN', 'Pembayaran tidak ditemukan.', 404);
        }

        if ($payment->isVoided()) {
            throw new DomainError('PEMBAYARAN_SUDAH_DIVOID', 'Pembayaran sudah di-void.', 409);
        }

        $invoice = Invoice::where('id', $payment->invoice_id)
            ->where('branch_id', $user->branch_id)
            ->first();

        if (! $invoice) {
            throw new DomainError('INVOICE_TIDAK_DITEMUKAN', 'Invoice tidak ditemukan.', 404);
        }

        if ($invoice->status === 'cancelled') {
            throw new DomainError('INVOICE_BATAL', 'Invoice sudah dibatalkan.', 409);
        }

        DbContext::transaction(
            $user->id,
            'Mengajukan void pembayaran invoice '.$invoice->invoice_no,
            $input['ip'] ?? '',
            function () use ($payment, $reason) {
                DB::table('approval_requests')->insert([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $payment->branch_id,
                    'request_type' => 'payment_void',
                    'entity_type' => 'payments',
                    'entity_id' => $payment->id,
                    'payload' => json_encode([]),
                    'reason' => $reason,
                    'status' => 'pending',
                    'requested_by' => $payment->recorded_by ?? auth()->id(),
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
