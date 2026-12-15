<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.view'), 403);

        $branchId = auth()->user()->branch_id;
        $status = $request->input('status');
        $search = $request->input('search', '');

        $query = DB::table('bookings')
            ->where('branch_id', $branchId)
            ->orderBy('scheduled_start', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_no', 'LIKE', '%'.$search.'%')
                    ->orWhere('contact_name', 'LIKE', '%'.$search.'%')
                    ->orWhere('contact_phone', 'LIKE', '%'.$search.'%');
            });
        }

        $bookings = $query->paginate(20);

        return view('booking.index', compact('bookings', 'status', 'search'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.create'), 403);

        $branchId = auth()->user()->branch_id;
        $customers = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $vehicles = DB::table('vehicles')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get();

        $services = DB::table('services')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('booking.create', compact('customers', 'vehicles', 'services'));
    }

    public function store(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.create'), 403);

        $request->validate([
            'customer_id' => ['sometimes', 'uuid'],
            'vehicle_id' => ['sometimes', 'uuid'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'contact_vehicle' => ['sometimes', 'string', 'max:255'],
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'source' => ['required', 'in:admin,telepon,whatsapp'],
            'complaint_note' => ['nullable', 'string'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['uuid'],
        ]);

        $branchId = auth()->user()->branch_id;
        $normalizedPhone = Phone::normalize($request->input('contact_phone'))->value;

        DbContext::transaction(
            auth()->user()->id,
            'Membuat booking admin',
            request()->ip(),
            function () use ($branchId, $request, $normalizedPhone) {
                $bookingId = (string) Str::uuid();
                $bookingNo = DocumentNumber::next($branchId, 'BKG');

                DB::table('bookings')->insert([
                    'id' => $bookingId,
                    'branch_id' => $branchId,
                    'booking_no' => $bookingNo,
                    'customer_id' => $request->input('customer_id'),
                    'vehicle_id' => $request->input('vehicle_id'),
                    'contact_name' => $request->input('contact_name'),
                    'contact_phone' => $normalizedPhone,
                    'contact_vehicle' => $request->input('contact_vehicle'),
                    'scheduled_start' => Carbon::parse($request->input('scheduled_start')),
                    'scheduled_end' => Carbon::parse($request->input('scheduled_end')),
                    'status' => 'confirmed',
                    'source' => $request->input('source', 'admin'),
                    'complaint_note' => $request->input('complaint_note'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($request->input('service_ids', []) as $serviceId) {
                    DB::table('booking_services')->insert([
                        'id' => (string) Str::uuid(),
                        'booking_id' => $bookingId,
                        'service_id' => $serviceId,
                    ]);
                }
            }
        );

        return redirect()->route('bookings.show', $bookingId ?? DB::table('bookings')->latest('created_at')->first()->id)
            ->with('success', 'Booking berhasil dibuat.');
    }

    public function show($id)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.view'), 403);

        $branchId = auth()->user()->branch_id;
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('branch_id', $branchId)
            ->first();

        abort_unless($booking, 404);

        $services = DB::table('booking_services as bs')
            ->join('services as s', 'bs.service_id', '=', 's.id')
            ->where('bs.booking_id', $id)
            ->select('s.code', 's.name', 's.default_price')
            ->get();

        $history = DB::table('status_history')
            ->where('entity_type', 'booking')
            ->where('entity_id', $id)
            ->orderBy('changed_at', 'desc')
            ->get();

        $customers = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $vehicles = DB::table('vehicles')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get();

        return view('booking.show', compact('booking', 'services', 'history', 'customers', 'vehicles'));
    }

    public function update(Request $request, $id)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.update'), 403);

        $branchId = auth()->user()->branch_id;
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('branch_id', $branchId)
            ->first();

        abort_unless($booking, 404);

        $request->validate([
            'scheduled_start' => ['sometimes', 'date'],
            'scheduled_end' => ['sometimes', 'date', 'after:scheduled_start'],
            'contact_name' => ['sometimes', 'string', 'max:255'],
            'contact_phone' => ['sometimes', 'string', 'max:20'],
            'contact_vehicle' => ['sometimes', 'string', 'max:255'],
            'complaint_note' => ['sometimes', 'nullable', 'string'],
        ]);

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah jadwal booking',
            request()->ip(),
            function () use ($id, $request) {
                $data = [];
                if ($request->filled('scheduled_start')) {
                    $data['scheduled_start'] = Carbon::parse($request->input('scheduled_start'));
                }
                if ($request->filled('scheduled_end')) {
                    $data['scheduled_end'] = Carbon::parse($request->input('scheduled_end'));
                }
                if ($request->filled('contact_name')) {
                    $data['contact_name'] = $request->input('contact_name');
                }
                if ($request->filled('contact_phone')) {
                    $data['contact_phone'] = Phone::normalize($request->input('contact_phone'))->value;
                }
                if ($request->filled('contact_vehicle')) {
                    $data['contact_vehicle'] = $request->input('contact_vehicle');
                }
                if ($request->filled('complaint_note')) {
                    $data['complaint_note'] = $request->input('complaint_note');
                }
                $data['updated_at'] = now();

                DB::table('bookings')->where('id', $id)->update($data);
            }
        );

        return back()->with('success', 'Booking berhasil diubah.');
    }

    public function transition(Request $request, $id)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'booking.update'), 403);

        $branchId = auth()->user()->branch_id;
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('branch_id', $branchId)
            ->first();

        abort_unless($booking, 404);

        $request->validate([
            'to_status' => ['required', 'in:confirmed,rescheduled,cancelled,checked_in,no_show'],
            'reason' => ['sometimes', 'string'],
        ]);

        $toStatus = $request->input('to_status');
        $reason = $request->input('reason');

        // Cek alasan wajib untuk batal
        if ($toStatus === 'cancelled' && empty($reason)) {
            return back()->withErrors(['reason' => 'Alasan wajib diisi untuk pembatalan booking.']);
        }

        DbContext::transaction(
            auth()->user()->id,
            'Transisi status booking: '.$booking->status.' -> '.$toStatus,
            request()->ip(),
            function () use ($id, $toStatus, $reason) {
                DB::table('bookings')
                    ->where('id', $id)
                    ->update(['status' => $toStatus, 'updated_at' => now(), 'cancel_reason' => $reason]);
            }
        );

        return back()->with('success', 'Status booking berhasil diubah.');
    }
}
