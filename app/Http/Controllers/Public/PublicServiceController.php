<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicServiceController extends Controller
{
    public function index()
    {
        $branchId = '00000000-0000-0000-000000000001';

        $services = DB::table('services')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $settings = Settings::forBranch($branchId);
        $whatsapp = $settings->publicWhatsappNumber();

        return response()->json([
            'services' => $services,
            'whatsapp_number' => $whatsapp,
        ]);
    }

    public function slots(Request $request)
    {
        $request->validate([
            'date' => ['required', 'date'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['uuid'],
        ]);

        $branchId = '00000000-0000-00000000-000000000001';
        $date = Carbon::parse($request->input('date'))->startOfDay();

        $settings = Settings::forBranch($branchId);
        $weeklyHours = $settings->weeklyHours();
        $slotMinutes = $settings->capacitySlotMinutes();
        $maxPerSlot = $settings->capacityMaxPerSlot();

        // Cek kalender bisnis untuk tanggal itu
        $calendar = DB::table('business_calendar')
            ->where('branch_id', $branchId)
            ->where('date', $date->toDateString())
            ->first();

        $slots = [];

        if ($calendar && $calendar->is_closed) {
            // Hari libur penuh, tidak ada slot
            return response()->json($slots);
        }

        $dayKey = strtolower($date->format('D')); // mon, tue, ...
        $dayMap = [
            'mon' => 'mon', 'tue' => 'tue', 'wed' => 'wed', 'thu' => 'thu',
            'fri' => 'fri', 'sat' => 'sat', 'sun' => 'sun',
        ];
        $dayKey = $dayMap[$dayKey] ?? null;

        $openClose = null;
        if ($calendar && ! $calendar->is_closed && $calendar->open_time && $calendar->close_time) {
            $openClose = ['open' => $calendar->open_time, 'close' => $calendar->close_time];
        } elseif ($dayKey && isset($weeklyHours[$dayKey])) {
            $wh = $weeklyHours[$dayKey];
            if ($wh === null) {
                return response()->json($slots); // Hari tutup
            }
            $openClose = ['open' => $wh['open'], 'close' => $wh['close']];
        }

        if (! $openClose) {
            return response()->json($slots);
        }

        $openTime = Carbon::parse($openClose['open']);
        $closeTime = Carbon::parse($openClose['close']);

        $current = $date->copy()->setTime($openTime->hour, $openTime->minute);
        $endTime = $date->copy()->setTime($closeTime->hour, $closeTime->minute);

        $now = now();

        while ($current < $endTime) {
            $slotEnd = $current->copy()->addMinutes($slotMinutes);

            // Slot harus selesai sebelum tutup
            if ($slotEnd > $endTime) {
                break;
            }

            // Hari ini: buang slot yang sudah lewat
            if ($date->isSameDay($now) && $slotEnd <= $now) {
                $current = $slotEnd;

                continue;
            }

            $load = DB::selectOne('SELECT fn_slot_load(?, ?, NULL) AS load', [$branchId, $current]);

            $available = true;
            if ($maxPerSlot > 0) {
                $available = (int) $load->load < (int) $maxPerSlot;
            }

            $slots[] = [
                'start' => $current->toISOString(),
                'end' => $slotEnd->toISOString(),
                'available' => $available,
                'load' => (int) $load->load,
                'max' => (int) $maxPerSlot,
            ];

            $current = $slotEnd;
        }

        return response()->json($slots);
    }
}
