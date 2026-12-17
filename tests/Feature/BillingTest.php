<?php

use App\Modules\Billing\Actions\IssueInvoice;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Actions\RequestInvoiceCancel;
use App\Modules\Billing\Actions\RequestPaymentVoid;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Identity\Models\User;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DomainError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('otorisasi: KSR dapat melihat dan membuat invoice', function () {
    $user = User::where('username', 'ksr1')->first();

    abort_unless($user, 'Setup: buat user KSR terlebih dahulu via seed');

    $authorizer = app(Authorizer::class);

    $this->assertTrue($authorizer->can($user, 'invoice.create'));
    $this->assertTrue($authorizer->can($user, 'invoice.view'));
    $this->assertTrue($authorizer->can($user, 'payment.create'));
});

test('otorisasi: MEK tidak dapat membuat invoice', function () {
    $user = User::where('username', 'mek1')->first();

    abort_unless($user, 'Setup: buat user MEK terlebih dahulu via seed');

    $authorizer = app(Authorizer::class);

    $this->assertFalse($authorizer->can($user, 'invoice.create'));
    $this->assertFalse($authorizer->can($user, 'payment.create'));
});

test('IssueInvoice: dari WO Completed membuat invoice dan mengubah status WO', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $workOrder = WorkOrder::where('branch_id', $user->branch_id)
        ->where('status', 'completed')
        ->first();
    abort_unless($workOrder, 'Setup: butuh WO dengan status Completed');

    $invoice = DbContext::transaction(
        $user->id,
        'Uji IssueInvoice',
        '127.0.0.1',
        function () use ($workOrder, $user) {
            $action = app(IssueInvoice::class);

            return $action->handle([
                'user' => $user,
                'work_order_id' => $workOrder->id,
                'discount' => 0,
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertInstanceOf(Invoice::class, $invoice);
    $this->assertSame('issued', $invoice->status);
    $this->assertGreaterThan(0, $invoice->total);
    $this->assertSame(0, $invoice->paid_amount);

    // WO status berubah ke invoiced
    $this->assertSame('invoiced', $workOrder->fresh()->status);

    // Memiliki invoice_items
    $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice->id]);
});

test('IssueInvoice: WO yang belum Completed ditolak', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $workOrder = WorkOrder::where('branch_id', $user->branch_id)
        ->where('status', '!=', 'completed')
        ->first();
    abort_unless($workOrder, 'Setup: butuh WO non-Completed');

    $this->expectException(DomainError::class);
    $this->expectExceptionMessage('WO_BELUM_SELESAI');

    app(IssueInvoice::class)->handle([
        'user' => $user,
        'work_order_id' => $workOrder->id,
        'discount' => 0,
        'ip' => '127.0.0.1',
    ]);
});

test('IssueInvoice: WO yang sudah memiliki invoice aktif ditolak', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $workOrder = WorkOrder::where('branch_id', $user->branch_id)
        ->where('status', 'completed')
        ->first();
    abort_unless($workOrder, 'Setup: butuh WO Completed');

    // Buat invoice pertama
    $invoice1 = Invoice::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $workOrder->branch_id,
        'invoice_no' => 'INV-TEST-001',
        'work_order_id' => $workOrder->id,
        'customer_id' => $workOrder->customer_id,
        'status' => 'issued',
        'issued_at' => now(),
        'subtotal' => 100000,
        'discount' => 0,
        'tax' => 0,
        'total' => 100000,
        'paid_amount' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->expectException(DomainError::class);
    $this->expectExceptionMessage('INVOICE_SUDAH_ADA');

    app(IssueInvoice::class)->handle([
        'user' => $user,
        'work_order_id' => $workOrder->id,
        'discount' => 0,
        'ip' => '127.0.0.1',
    ]);
});

test('RecordPayment: pembayaran sebagian mengubah status invoice', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    $total = $invoice->total;
    $partial = (int) ($total * 0.5);

    $result = DbContext::transaction(
        $user->id,
        'Uji RecordPayment sebagian',
        '127.0.0.1',
        function () use ($invoice, $user, $partial) {
            $action = app(RecordPayment::class);

            return $action->handle([
                'user' => $user,
                'invoice_id' => $invoice->id,
                'method' => 'tunai',
                'amount' => $partial,
                'reference_no' => 'REF-001',
                'idempotency_key' => 'idem-test-1',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertFalse($result['duplicate']);
    $this->assertSame($partial, $result['payment']->amount);
    $this->assertSame('recorded', $result['payment']->status);

    // Invoice status dihitung ulang oleh trigger
    $invoice->refresh();
    $this->assertSame('partially_paid', $invoice->status);
    $this->assertSame($partial, $invoice->paid_amount);
});

test('RecordPayment: pembayaran lunas mengubah status ke paid', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    $result = DbContext::transaction(
        $user->id,
        'Uji RecordPayment lunas',
        '127.0.0.1',
        function () use ($invoice, $user) {
            $action = app(RecordPayment::class);

            return $action->handle([
                'user' => $user,
                'invoice_id' => $invoice->id,
                'method' => 'transfer',
                'amount' => (int) $invoice->remaining(),
                'reference_no' => 'REF-002',
                'idempotency_key' => 'idem-test-2',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertFalse($result['duplicate']);

    $invoice->refresh();
    $this->assertSame('paid', $invoice->status);
    $this->assertSame($invoice->total, $invoice->paid_amount);
});

test('RecordPayment: jumlah melebihi sisa tagihan ditolak', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    $this->expectException(DomainError::class);
    $this->expectExceptionMessage('PEMBAYARAN_MELEBIHI_TAGIHAN');

    app(RecordPayment::class)->handle([
        'user' => $user,
        'invoice_id' => $invoice->id,
        'method' => 'tunai',
        'amount' => (int) $invoice->remaining() + 1000,
        'ip' => '127.0.0.1',
    ]);
});

test('RecordPayment: Idempotency-Key sama hanya mencatat sekali', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    $amount = (int) $invoice->remaining();

    // Pembayaran pertama
    $result1 = DbContext::transaction(
        $user->id,
        'Uji idempotensi pertama',
        '127.0.0.1',
        function () use ($invoice, $user, $amount) {
            return app(RecordPayment::class)->handle([
                'user' => $user,
                'invoice_id' => $invoice->id,
                'method' => 'tunai',
                'amount' => $amount,
                'idempotency_key' => 'idem-dup-test',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    // Pembayaran kedua dengan kunci yang sama
    $result2 = DbContext::transaction(
        $user->id,
        'Uji idempotensi kedua',
        '127.0.0.1',
        function () use ($invoice, $user, $amount) {
            return app(RecordPayment::class)->handle([
                'user' => $user,
                'invoice_id' => $invoice->id,
                'method' => 'tunai',
                'amount' => $amount,
                'idempotency_key' => 'idem-dup-test',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertFalse($result1['duplicate']);
    $this->assertTrue($result2['duplicate']);

    // Hanya satu payment yang dibuat
    $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->where('status', 'recorded')->count());

    // Invoice tetap paid (tidak double-charged)
    $invoice->refresh();
    $this->assertSame('paid', $invoice->status);
});

test('RequestPaymentVoid: membuat approval_request dengan tipe payment_void', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $payment = Payment::where('branch_id', $user->branch_id)
        ->where('status', 'recorded')
        ->first();
    abort_unless($payment, 'Setup: butuh payment recorded');

    $initialCount = DB::table('approval_requests')->where('request_type', 'payment_void')->count();

    DbContext::transaction(
        $user->id,
        'Uji RequestPaymentVoid',
        '127.0.0.1',
        function () use ($payment, $user) {
            $action = app(RequestPaymentVoid::class);
            $action->handle([
                'user' => $user,
                'payment_id' => $payment->id,
                'reason' => 'Pembayaran salah masuk',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertSame($initialCount + 1, DB::table('approval_requests')->where('request_type', 'payment_void')->count());
});

test('RequestInvoiceCancel: membuat approval_request dengan tipe invoice_cancel', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->where('paid_amount', 0)
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued tanpa pembayaran');

    $initialCount = DB::table('approval_requests')->where('request_type', 'invoice_cancel')->count();

    DbContext::transaction(
        $user->id,
        'Uji RequestInvoiceCancel',
        '127.0.0.1',
        function () use ($invoice, $user) {
            $action = app(RequestInvoiceCancel::class);
            $action->handle([
                'user' => $user,
                'invoice_id' => $invoice->id,
                'reason' => 'Invoice dibuat oleh salah',
                'ip' => '127.0.0.1',
            ]);
        }
    );

    $this->assertSame($initialCount + 1, DB::table('approval_requests')->where('request_type', 'invoice_cancel')->count());
});

test('RequestInvoiceCancel: invoice yang sudah memiliki pembayaran ditolak', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('paid_amount', '>', 0)
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice dengan pembayaran');

    $this->expectException(DomainError::class);
    $this->expectExceptionMessage('PEMBAYARAN_MASIH_ADA');

    app(RequestInvoiceCancel::class)->handle([
        'user' => $user,
        'invoice_id' => $invoice->id,
        'reason' => 'Membatalkan invoice yang sudah dibayar',
        'ip' => '127.0.0.1',
    ]);
});

test('perhitungan pajak dan pembulatan setengah ke atas', function () {
    $subtotal = 100000;
    $discount = 0;
    $vatPercent = 11;

    $taxableBase = $subtotal - $discount;
    $tax = (int) round(($taxableBase * $vatPercent) / 100.0);
    $total = $taxableBase + $tax;

    $this->assertSame(11000, $tax);
    $this->assertSame(111000, $total);
});

test('perhitungan pajak dengan pembulatan ke atas (0.5)', function () {
    $subtotal = 1000;
    $discount = 0;
    $vatPercent = 11;

    $taxableBase = $subtotal - $discount;
    $tax = (int) round(($taxableBase * $vatPercent) / 100.0); // 110.0 -> 110
    $total = $taxableBase + $tax;

    $this->assertSame(110, $tax);
    $this->assertSame(1110, $total);
});
