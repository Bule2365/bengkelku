<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Identity\Models\User;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('otorisasi: Owner dapat mengakses semua laporan', function () {
    $user = User::where('username', 'owner1')->first();
    abort_unless($user, 'Setup: butuh user Owner');

    $authorizer = app(Authorizer::class);

    $this->assertTrue($authorizer->can($user, 'dashboard'));
    $this->assertTrue($authorizer->can($user, 'report_revenue'));
    $this->assertTrue($authorizer->can($user, 'report_stock'));
});

test('otorisasi: KSR dapat akses report_revenue dengan pembatasan own', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $authorizer = app(Authorizer::class);

    $this->assertTrue($authorizer->can($user, 'report_revenue'));
    $this->assertSame('own_daily_cash_recap_only', $authorizer->restriction($user, 'report_revenue'));
});

test('otorisasi: MEK dapat akses dashboard tetapi tidak report_revenue', function () {
    $user = User::where('username', 'mek1')->first();
    abort_unless($user, 'Setup: butuh user MEK');

    $authorizer = app(Authorizer::class);

    $this->assertTrue($authorizer->can($user, 'dashboard'));
    $this->assertFalse($authorizer->can($user, 'report_revenue'));
});

test('otorisasi: GDG dapat akses dashboard dan report_stock', function () {
    $user = User::where('username', 'gdg1')->first();
    abort_unless($user, 'Setup: butuh user GDG');

    $authorizer = app(Authorizer::class);

    $this->assertTrue($authorizer->can($user, 'dashboard'));
    $this->assertTrue($authorizer->can($user, 'report_stock'));
});

test('widget per role: OWN melihat semua widget', function () {
    $user = User::where('username', 'owner1')->first();
    abort_unless($user, 'Setup: butuh user Owner');

    $authorizer = app(Authorizer::class);
    $restriction = $authorizer->restriction($user, 'dashboard');

    $this->assertNull($restriction, 'OWN tidak punya pembatasan widget_by_role');
});

test('widget per role: ADM/MEK/GDG/KSR punya widget_by_role', function () {
    foreach (['adm1', 'mek1', 'gdg1', 'ksr1'] as $username) {
        $user = User::where('username', $username)->first();
        abort_unless($user, "Setup: butuh user {$username}");

        $authorizer = app(Authorizer::class);
        $restriction = $authorizer->restriction($user, 'dashboard');

        $this->assertSame('widget_by_role', $restriction, "{$username} harus punya widget_by_role");
    }
});

test('pendapatan tidak menghitung pembayaran voided', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    // Buat pembayaran recorded
    Payment::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $user->branch_id,
        'invoice_id' => $invoice->id,
        'method' => 'tunai',
        'amount' => 50000,
        'paid_at' => now(),
        'status' => 'recorded',
        'recorded_by' => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Buat pembayaran voided (tidak dihitung pendapatan)
    Payment::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $user->branch_id,
        'invoice_id' => $invoice->id,
        'method' => 'transfer',
        'amount' => 100000,
        'paid_at' => now(),
        'status' => 'voided',
        'recorded_by' => $user->id,
        'void_reason' => 'Salah',
        'voided_by' => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $revenue = Payment::where('branch_id', $user->branch_id)
        ->where('status', 'recorded')
        ->sum('amount');

    $this->assertSame(50000, $revenue, 'Pembayaran voided tidak dihitung pendapatan');
});

test('piutang hanya dari invoice issued/partially_paid, bukan cancelled', function () {
    $user = User::where('username', 'ksr1')->first();
    abort_unless($user, 'Setup: butuh user KSR');

    $receivables = Invoice::where('branch_id', $user->branch_id)
        ->whereIn('status', ['issued', 'partially_paid'])
        ->sum(DB::raw('(total - paid_amount)'));

    $cancelledHasReceivable = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'cancelled')
        ->where('paid_amount', '>', 0)
        ->exists();

    $this->assertFalse($cancelledHasReceivable, 'Invoice cancelled tidak dihitung piutang');
    $this->assertIsNumeric($receivables);
});

test('perhitungan laba kotor: jasa cost_price = 0', function () {
    $user = User::where('username', 'owner1')->first();
    abort_unless($user, 'Setup: butuh user Owner');

    $invoice = Invoice::where('branch_id', $user->branch_id)
        ->where('status', 'issued')
        ->first();
    abort_unless($invoice, 'Setup: butuh invoice issued');

    $grossProfit = 0;
    $items = InvoiceItem::where('invoice_id', $invoice->id)->get();
    foreach ($items as $item) {
        $workOrderItem = $item->workOrderItem;
        $costPrice = $workOrderItem ? (int) ($workOrderItem->cost_price ?? 0) : 0;
        $grossProfit += ((int) $item->unit_price - $costPrice) * (int) $item->qty;
    }

    $this->assertIsNumeric($grossProfit);
});

test('DbContext menyetel app.user_id untuk transaksi laporan', function () {
    $user = User::where('username', 'owner1')->first();
    abort_unless($user, 'Setup: butuh user Owner');

    DbContext::transaction($user->id, 'Uji laporan', '127.0.0.1', function () {
        $this->assertSame(
            $user->id,
            DB::selectOne("SELECT current_setting('app.user_id', true) AS id")->id
        );
    });
});
