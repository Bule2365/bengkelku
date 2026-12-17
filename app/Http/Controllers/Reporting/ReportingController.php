<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportingController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function dashboard(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->branch_id;

        abort_unless($this->authorizer->can($user, 'dashboard'), 403);

        $widgetByRole = $this->authorizer->restriction($user, 'dashboard') === 'widget_by_role';
        $role = $user->roles->first()->code ?? 'OWN';

        $today = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $data = [
            'role' => $role,
            'widgetByRole' => $widgetByRole,
            'showBooking' => ! $widgetByRole || in_array($role, ['OWN', 'ADM'], true),
            'showWO' => ! $widgetByRole || in_array($role, ['OWN', 'ADM', 'MEK'], true),
            'showStock' => ! $widgetByRole || in_array($role, ['OWN', 'GDG'], true),
            'showInvoice' => ! $widgetByRole || in_array($role, ['OWN', 'KSR'], true),
        ];

        if ($data['showBooking']) {
            $data['bookingsToday'] = DB::table('bookings')
                ->where('branch_id', $branchId)
                ->whereDate('scheduled_start', $today)
                ->count();
        }

        if ($data['showWO']) {
            $data['woInProgress'] = WorkOrder::where('branch_id', $branchId)
                ->whereIn('status', ['in_progress', 'waiting_for_parts', 'quality_control'])
                ->count();
            $data['woCompleted'] = WorkOrder::where('branch_id', $branchId)
                ->where('status', 'completed')
                ->count();
            $data['woInvoiced'] = WorkOrder::where('branch_id', $branchId)
                ->where('status', 'invoiced')
                ->count();

            if ($role === 'MEK') {
                $data['myWO'] = WorkOrder::where('branch_id', $branchId)
                    ->whereExists(function ($q) use ($user) {
                        $q->select(DB::raw(1))
                            ->from('work_order_mechanics')
                            ->whereColumn('work_order_mechanics.work_order_id', 'work_orders.id')
                            ->where('work_order_mechanics.mechanic_id', $user->id);
                    })
                    ->whereIn('status', ['in_progress', 'quality_control'])
                    ->get();
            }
        }

        if ($data['showStock']) {
            $data['stockShortage'] = DB::table('v_stock_shortage')
                ->where('branch_id', $branchId)
                ->limit(10)
                ->get();
        }

        if ($data['showInvoice']) {
            $data['unpaidInvoices'] = Invoice::where('branch_id', $branchId)
                ->whereIn('status', ['issued', 'partially_paid'])
                ->orderBy('issued_at', 'desc')
                ->limit(10)
                ->get();
        }

        return view('reports.dashboard', $data);
    }

    public function revenue(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->branch_id;

        abort_unless($this->authorizer->can($user, 'report_revenue'), 403);

        // KSR restriction: own_daily_cash_recap_only - only their own payments
        $ownRecapOnly = $this->authorizer->restriction($user, 'report_revenue') === 'own_daily_cash_recap_only';

        $from = $request->input('from', now()->timezone('Asia/Jakarta')->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', now()->timezone('Asia/Jakarta')->endOfMonth()->format('Y-m-d'));

        // Pendapatan = pembayaran recorded pada periode (bukan voided)
        $paymentQuery = Payment::where('branch_id', $branchId)
            ->where('status', 'recorded')
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to);

        if ($ownRecapOnly) {
            $paymentQuery->where('recorded_by', $user->id);
        }

        $payments = $paymentQuery->get();
        $revenue = $payments->sum('amount');

        // Piutang = sisa tagihan invoice issued/partially_paid
        $invoiceQuery = Invoice::where('branch_id', $branchId)
            ->whereIn('status', ['issued', 'partially_paid']);

        if ($ownRecapOnly) {
            $invoiceQuery->whereHas('payments', function ($q) use ($user) {
                $q->where('recorded_by', $user->id);
            });
        }

        $invoices = $invoiceQuery->get();
        $receivables = $invoices->sum(fn ($inv) => $inv->remaining());

        // Laba kotor sederhana = Σ(unit_price − cost_price) × qty pada item invoice
        // Jasa: cost_price = 0
        $grossProfit = 0;
        foreach ($invoices as $invoice) {
            $items = InvoiceItem::where('invoice_id', $invoice->id)->get();
            foreach ($items as $item) {
                $workOrderItem = $item->workOrderItem;
                if ($workOrderItem) {
                    $costPrice = (int) ($workOrderItem->cost_price ?? 0);
                } else {
                    $costPrice = 0;
                }
                $grossProfit += ((int) $item->unit_price - $costPrice) * (int) $item->qty;
            }
        }

        return view('reports.revenue', compact(
            'revenue', 'receivables', 'grossProfit', 'from', 'to',
            'payments', 'invoices', 'ownRecapOnly'
        ));
    }

    public function stock(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->branch_id;

        abort_unless($this->authorizer->can($user, 'report_stock'), 403);

        $from = $request->input('from', now()->timezone('Asia/Jakarta')->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', now()->timezone('Asia/Jakarta')->endOfMonth()->format('Y-m-d'));

        // Nilai stok = Σ on_hand × cost_price dari v_stock_balance
        $stockBalance = DB::table('v_stock_balance')
            ->where('branch_id', $branchId)
            ->get();

        $stockValue = 0;
        foreach ($stockBalance as $item) {
            $stockValue += (int) ($item->on_hand ?? 0) * (int) ($item->cost_price ?? 0);
        }

        // Pemakaian per periode = stock_movements wo_usage direction=-1
        $usage = DB::table('stock_movements')
            ->where('branch_id', $branchId)
            ->where('movement_type', 'wo_usage')
            ->where('direction', -1)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->get();

        $usageTotal = $usage->sum(fn ($m) => (float) $m->qty);

        // Stok menipis (below_min)
        $lowStock = DB::table('v_stock_balance')
            ->where('branch_id', $branchId)
            ->where('below_min', true)
            ->get();

        return view('reports.stock', compact(
            'stockValue', 'stockBalance', 'usageTotal', 'usage', 'lowStock', 'from', 'to'
        ));
    }

    public function service(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->branch_id;

        abort_unless($this->authorizer->can($user, 'dashboard'), 403);

        $from = $request->input('from', now()->timezone('Asia/Jakarta')->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', now()->timezone('Asia/Jakarta')->endOfMonth()->format('Y-m-d'));

        // Jumlah WO per status
        $woByStatus = WorkOrder::where('branch_id', $branchId)
            ->whereBetween('updated_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get();

        // Rata-rata waktu pengerjaan dari status_history (mulai kerja → Completed)
        $avgCompletion = DB::table('status_history as sh1')
            ->join('status_history as sh2', function ($q) {
                $q->on('sh1.entity_id', '=', 'sh2.entity_id')
                    ->on('sh1.entity_type', '=', 'sh2.entity_type')
                    ->where('sh2.from_status', '=', 'in_progress')
                    ->where('sh2.to_status', '=', 'completed');
            })
            ->where('sh1.entity_type', 'work_order')
            ->where('sh1.from_status', 'in_progress')
            ->where('sh1.to_status', 'completed')
            ->where('sh1.changed_at', '>=', $from.' 00:00:00')
            ->where('sh1.changed_at', '<=', $to.' 23:59:59')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (sh2.changed_at - sh1.changed_at)) / 3600) as avg_hours')
            ->first();

        return view('reports.service', compact(
            'woByStatus', 'avgCompletion', 'from', 'to'
        ));
    }

    public function exportCsv(Request $request, string $type)
    {
        $user = auth()->user();
        $branchId = $user->branch_id;

        abort_unless($this->authorizer->can($user, 'report_stock'), 403);

        $from = $request->input('from', now()->timezone('Asia/Jakarta')->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', now()->timezone('Asia/Jakarta')->endOfMonth()->format('Y-m-d'));

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"laporan_{$type}_{$from}_to_{$to}.csv\"",
        ];

        $callback = function () use ($type, $branchId) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'stock') {
                fputcsv($handle, ['SKU', 'Nama', 'Stok On Hand', 'Harga Pokok', 'Nilai Stok'], ';');

                $rows = DB::table('v_stock_balance')
                    ->where('branch_id', $branchId)
                    ->get();

                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->sku ?? '',
                        $row->name ?? '',
                        $row->on_hand ?? 0,
                        $row->cost_price ?? 0,
                        ((int) ($row->on_hand ?? 0) * (int) ($row->cost_price ?? 0)),
                    ], ';');
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
