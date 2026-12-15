<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\DocumentNumber;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class PublicBookingController extends Controller
{
    public function slots(Request $request)
    {
        $request->validate([
            'date' => ['required', 'date'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['uuid'],
        ]);

        $branchId = '00000000-0000-0000-0000-000000000001';
        $date = Carbon::parse($request->input('date'))->startOfDay();

        $slots = [];
        for ($hour = 8; $hour <= 16; $hour++) {
            $start = $date->copy()->setHour($hour)->setMinute(0);
            $end = $start->copy()->addHour();

            $load = DB::selectOne('SELECT fn_slot_load(?, ?, NULL) AS load', [$branchId, $start]);
            $max = DB::table('workshop_settings')
                ->where('branch_id', $branchId)
                ->where('key', 'capacity.max_per_slot')
                ->value('value');

            $max = $max ?? 0;
            $available = $max <= 0 ? true : (int) $load->load < (int) $max;

            $slots[] = [
                'start' => $start->toISOString(),
                'end' => $end->toISOString(),
                'available' => $available,
                'load' => (int) $load->load,
                'max' => (int) $max,
            ];
        }

        return response()->json($slots);
    }

    public function store(Request $request)
    {
        $throttleKey = 'public.booking.'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return response()->json(['code' => 'TERLALU_BANYAK_PERCOBAAN', 'message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429);
        }

        $request->validate([
            'booking_no' => ['sometimes', 'string'],
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string'],
            'contact_vehicle' => ['sometimes', 'string', 'max:255'],
            'expires_at' => ['sometimes', 'date'],
        ]);

        RateLimiter::hit($throttleKey, 300);

        $branchId = '00000000-0000-0000-0000-000000000001';
        $bookingNo = $request->input('booking_no') ?? DocumentNumber::next($branchId, 'BKG');

        try {
            $booking = DB::table('bookings')->insertGetId([
                'branch_id' => $branchId,
                'booking_no' => $bookingNo,
                'scheduled_start' => Carbon::parse($request->input('scheduled_start')),
                'scheduled_end' => Carbon::parse($request->input('scheduled_end')),
                'status' => 'pending',
                'source' => 'web',
                'contact_name' => $request->input('contact_name'),
                'contact_phone' => $request->input('contact_phone'),
                'contact_vehicle' => $request->input('contact_vehicle'),
                'expires_at' => $request->input('expires_at'),
                'consent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            RateLimiter::clear($throttleKey);

            return response()->json(['id' => $booking, 'booking_no' => $bookingNo, 'status' => 'pending'], 201);
        } catch (QueryException $e) {
            return response()->json(['code' => 'KAPASITAS_PENUH', 'message' => 'Slot ini sudah penuh. Silakan pilih slot lain.'], 409);
        }
    }
}
