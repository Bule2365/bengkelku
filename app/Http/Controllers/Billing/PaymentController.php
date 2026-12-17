<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Actions\RequestInvoiceCancel;
use App\Modules\Billing\Actions\RequestPaymentVoid;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Support\Authorizer;
use App\Support\DomainError;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function store(Request $request, Invoice $invoice, RecordPayment $recordPayment)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'payment.create'), 403);

        if ($invoice->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        if ($invoice->status === 'cancelled') {
            return back()->withErrors(['payment' => 'Invoice sudah dibatalkan.']);
        }

        $request->validate([
            'method' => ['required', 'string', 'in:tunai,transfer,qris,lainnya'],
            'amount' => ['required', 'integer', 'min:1'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        try {
            $result = $recordPayment->handle([
                'user' => auth()->user(),
                'invoice_id' => $invoice->id,
                'method' => $request->input('method'),
                'amount' => (int) $request->input('amount'),
                'reference_no' => $request->input('reference_no'),
                'idempotency_key' => $idempotencyKey,
                'ip' => $request->ip(),
            ]);

            $message = $result['duplicate']
                ? 'Pembayaran sudah dicatat sebelumnya (duplikat Idempotency-Key).'
                : 'Pembayaran sebesar Rp '.number_format($result['payment']->amount, 0, ',', '.').' berhasil dicatat.';

            return redirect()
                ->route('invoices.show', $invoice)
                ->with('success', $message);
        } catch (DomainError $e) {
            return back()->withErrors(['payment' => $e->getMessage()])->withInput();
        }
    }

    public function requestVoid(Request $request, Payment $payment, RequestPaymentVoid $requestPaymentVoid)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'payment.create'), 403);

        if ($payment->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'reason' => ['required', 'string'],
        ]);

        try {
            $requestPaymentVoid->handle([
                'user' => auth()->user(),
                'payment_id' => $payment->id,
                'reason' => $request->input('reason'),
                'ip' => $request->ip(),
            ]);

            return back()->with('success', 'Permintaan void pembayaran telah diajukan dan menunggu persetujuan Owner.');
        } catch (DomainError $e) {
            return back()->withErrors(['void' => $e->getMessage()])->withInput();
        }
    }

    public function requestCancel(Request $request, Invoice $invoice, RequestInvoiceCancel $requestInvoiceCancel)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.create'), 403);

        if ($invoice->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'reason' => ['required', 'string'],
        ]);

        try {
            $requestInvoiceCancel->handle([
                'user' => auth()->user(),
                'invoice_id' => $invoice->id,
                'reason' => $request->input('reason'),
                'ip' => $request->ip(),
            ]);

            return back()->with('success', 'Permintaan pembatalan invoice telah diajukan dan menunggu persetujuan Owner.');
        } catch (DomainError $e) {
            return back()->withErrors(['cancel' => $e->getMessage()])->withInput();
        }
    }
}
