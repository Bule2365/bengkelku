<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Queries\InvoiceStatusForWorkOrder;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryController extends Controller
{
    protected Authorizer $authorizer;

    protected InvoiceStatusForWorkOrder $invoiceStatus;

    public function __construct(Authorizer $authorizer, InvoiceStatusForWorkOrder $invoiceStatus)
    {
        $this->authorizer = $authorizer;
        $this->invoiceStatus = $invoiceStatus;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        if ($workOrder->status !== 'invoiced') {
            return back()->withErrors(['status' => 'Penyerahan hanya dapat dilakukan pada WO yang statusnya Ditagih.']);
        }

        $invoiceStatus = $this->invoiceStatus->status($workOrder->id);

        if ($invoiceStatus !== 'paid') {
            return back()->withErrors(['invoice' => 'Kendaraan hanya dapat diserahkan setelah invoice lunas (paid). Status saat ini: '.ucfirst($invoiceStatus ?? 'belum ada invoice').'.']);
        }

        return view('service.delivery.create', compact('workOrder'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'delivered_to' => ['required', 'string', 'max:255'],
            'delivered_odometer' => ['nullable', 'integer', 'min:0'],
        ]);

        $invoiceStatus = $this->invoiceStatus->status($workOrder->id);
        if ($invoiceStatus !== 'paid') {
            return back()->withErrors(['invoice' => 'Kendaraan hanya dapat diserahkan setelah invoice lunas (paid).']);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Penyerahan kendaraan WO',
            $request->ip(),
            function () use ($workOrder, $request, $user) {
                $workOrder->update([
                    'delivered_at' => now(),
                    'delivered_to' => $request->input('delivered_to'),
                    'delivered_odometer' => $request->input('delivered_odometer'),
                    'status' => 'closed',
                    'updated_at' => now(),
                ]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => 'invoiced',
                    'to_status' => 'closed',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'Kendaraan diserahkan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('service.work-orders.show', $workOrder)->with('success', 'Kendaraan telah diserahkan. WO ditutup.');
    }
}
