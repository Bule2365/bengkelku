<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\IssueInvoice;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DomainError;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.view'), 403);

        $branchId = auth()->user()->branch_id;

        $invoices = Invoice::where('branch_id', $branchId)
            ->orderBy('issued_at', 'desc')
            ->get();

        return view('billing.index', compact('invoices'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.create'), 403);

        $branchId = auth()->user()->branch_id;

        $completedWOs = WorkOrder::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('invoices')
                    ->whereColumn('invoices.work_order_id', 'work_orders.id')
                    ->where('invoices.status', '!=', 'cancelled');
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('billing.create', compact('completedWOs'));
    }

    public function store(Request $request, IssueInvoice $issueInvoice)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.create'), 403);

        $request->validate([
            'work_order_id' => ['required', 'uuid'],
            'discount' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $invoice = $issueInvoice->handle([
                'user' => auth()->user(),
                'work_order_id' => $request->input('work_order_id'),
                'discount' => $request->input('discount', 0),
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->route('invoices.show', $invoice)
                ->with('success', 'Invoice '.$invoice->invoice_no.' berhasil terbit.');
        } catch (DomainError $e) {
            return back()->withErrors(['invoice' => $e->getMessage()])->withInput();
        }
    }

    public function show(Invoice $invoice)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.view'), 403);

        if ($invoice->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $items = InvoiceItem::where('invoice_id', $invoice->id)
            ->orderBy('id')
            ->get();

        $payments = Payment::where('invoice_id', $invoice->id)
            ->orderBy('paid_at', 'desc')
            ->get();

        $settings = Settings::forBranch($invoice->branch_id);

        return view('billing.show', compact('invoice', 'items', 'payments', 'settings'));
    }

    public function pdf(Invoice $invoice)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'invoice.view'), 403);

        if ($invoice->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $items = InvoiceItem::where('invoice_id', $invoice->id)
            ->orderBy('id')
            ->get();

        $settings = Settings::forBranch($invoice->branch_id);

        return view('billing.pdf', compact('invoice', 'items', 'settings'));
    }
}
