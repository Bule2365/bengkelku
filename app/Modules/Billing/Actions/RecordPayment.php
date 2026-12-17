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

class RecordPayment
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function handle(array $input): array
    {
        $user = $input['user'];
        $invoiceId = $input['invoice_id'];
        $method = $input['method'];
        $amount = (int) $input['amount'];
        $referenceNo = $input['reference_no'] ?? null;
        $idempotencyKey = $input['idempotency_key'] ?? null;

        abort_unless($this->authorizer->can($user, 'payment.create'), 403);

        $invoice = Invoice::where('id', $invoiceId)
            ->where('branch_id', $user->branch_id)
            ->first();

        if (! $invoice) {
            throw new DomainError('INVOICE_TIDAK_DITEMUKAN', 'Invoice tidak ditemukan.', 404);
        }

        if ($invoice->status === 'cancelled') {
            throw new DomainError('INVOICE_BATAL', 'Invoice sudah dibatalkan.', 409);
        }

        if ($amount <= 0) {
            throw new DomainError('JUMLAH_TIDAK_VALID', 'Jumlah pembayaran harus lebih besar dari nol.', 422);
        }

        $remaining = $invoice->remaining();
        if ($amount > $remaining) {
            throw new DomainError('PEMBAYARAN_MELEBIHI_TAGIHAN', 'Jumlah melebihi sisa tagihan.', 422);
        }

        // Idempotensi: cek kunci duplikat
        if ($idempotencyKey) {
            $existing = DB::table('idempotency_keys')
                ->where('key', $idempotencyKey)
                ->where('endpoint', 'invoice_payment')
                ->first();

            if ($existing) {
                $response = json_decode($existing->response, true);

                return [
                    'payment' => Payment::find($response['payment_id'] ?? null),
                    'duplicate' => true,
                    'invoice' => $invoice,
                ];
            }
        }

        return DbContext::transaction(
            $user->id,
            'Mencatat pembayaran invoice '.$invoice->invoice_no,
            $input['ip'] ?? '',
            function () use ($invoice, $user, $method, $amount, $referenceNo, $idempotencyKey) {
                $payment = Payment::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $invoice->branch_id,
                    'invoice_id' => $invoice->id,
                    'method' => $method,
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_no' => $referenceNo,
                    'status' => 'recorded',
                    'recorded_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Simpan kunci idempotensi
                if ($idempotencyKey) {
                    DB::table('idempotency_keys')->insert([
                        'id' => (string) Str::uuid(),
                        'key' => $idempotencyKey,
                        'endpoint' => 'invoice_payment',
                        'request_hash' => hash('sha256', json_encode([
                            'invoice_id' => $invoice->id,
                            'method' => $method,
                            'amount' => $amount,
                        ])),
                        'response' => json_encode(['payment_id' => $payment->id]),
                        'created_at' => now(),
                    ]);
                }

                // Refresh invoice dari database (trigger telah menghitung ulang status)
                $invoice->refresh();

                return [
                    'payment' => $payment,
                    'duplicate' => false,
                    'invoice' => $invoice,
                ];
            }
        );
    }
}
