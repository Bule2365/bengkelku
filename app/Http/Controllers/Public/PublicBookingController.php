<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use App\Support\Captcha\CaptchaVerifier;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use App\Support\Phone;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PublicBookingController extends Controller
{
    protected Authorizer $authorizer;

    protected CaptchaVerifier $captcha;

    public function __construct(Authorizer $authorizer, CaptchaVerifier $captcha)
    {
        $this->authorizer = $authorizer;
        $this->captcha = $captcha;
    }

    public function slots(Request $request)
    {
        return app(PublicServiceController::class)->slots($request);
    }

    public function store(Request $request)
    {
        $remoteIp = $request->ip();
        $contactPhone = $request->input('contact_phone', '');
        $contactPhoneNorm = Phone::normalize($contactPhone)->value;

        // Honeypot: field yang harus kosong untuk manusia, diisi oleh bot
        if ($request->filled('website_url') || $request->filled('confirm_email')) {
            RateLimiter::hit('public.booking.ip.'.$remoteIp, 300);
            RateLimiter::hit('public.booking.phone.'.$contactPhoneNorm, 300);

            return response()->json([
                'code' => 'TERLALU_BANYAK_PERCOBAAN',
                'message' => 'Terlalu banyak percobaan. Coba lagi nanti.',
            ], 429);
        }

        // Rate limiting per IP dan per telepon
        $ipKey = 'public.booking.ip.'.$remoteIp;
        $phoneKey = 'public.booking.phone.'.$contactPhoneNorm;

        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            return response()->json([
                'code' => 'TERLALU_BANYAK_PERCOBAAN',
                'message' => 'Terlalu banyak percobaan dari IP ini. Coba lagi nanti.',
            ], 429);
        }

        if (RateLimiter::tooManyAttempts($phoneKey, 10)) {
            return response()->json([
                'code' => 'TERLALU_BANYAK_PERCOBAAN',
                'message' => 'Terlalu banyak percobaan dari nomor telepon ini. Coba lagi nanti.',
            ], 429);
        }

        // Captcha verifikasi
        $captchaToken = $request->input('captcha_token', '');
        if (! $this->captcha->verify($captchaToken, $remoteIp)) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($phoneKey, 300);

            return response()->json([
                'code' => 'CAPTCHA_DITOLAK',
                'message' => 'Verifikasi CAPTCHA gagal. Silakan coba lagi.',
            ], 422);
        }

        $request->validate([
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'contact_vehicle' => ['sometimes', 'string', 'max:255'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['uuid'],
            'idempotency_key' => ['sometimes', 'string', 'max:255'],
        ]);

        // Idempotency-Key: cek apakah request sama sudah diproses
        $idempotencyKey = $request->input('idempotency_key');
        if ($idempotencyKey) {
            $existing = DB::table('idempotency_keys')
                ->where('endpoint', 'public.bookings.store')
                ->where('key', $idempotencyKey)
                ->first();

            if ($existing) {
                return response()->json(json_decode($existing->response, true), $existing->status_code);
            }
        }

        RateLimiter::hit($ipKey, 300);
        RateLimiter::hit($phoneKey, 300);

        $branchId = '00000000-0000-0000-000000000001';

        // Cek batas Pending aktif per telepon
        $pendingCount = DB::table('bookings')
            ->where('branch_id', $branchId)
            ->where('contact_phone', $contactPhoneNorm)
            ->where('status', 'pending')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

        $maxPending = (int) app(Settings::class)->forBranch($branchId)->maxPendingPerPhone();

        if ($pendingCount >= $maxPending) {
            return response()->json([
                'code' => 'TERLALU_BANYAK_PENDING',
                'message' => 'Anda sudah memiliki booking menunggu konfirmasi yang terbatas. Silakan tunggu hingga dikonfirmasi atau dibatalkan.',
            ], 429);
        }

        $bookingNo = DocumentNumber::next($branchId, 'BKG');
        $expiresAt = Carbon::parse($request->input('expires_at', now()->addMinutes(1440)));

        try {
            $bookingId = DB::transaction(function () use ($branchId, $bookingNo, $request, $contactPhoneNorm, $expiresAt) {
                $id = (string) Str::uuid();

                DbContext::transaction(
                    null,
                    'Booking publik lewat web',
                    request()->ip(),
                    function () use ($id, $branchId, $bookingNo, $request, $contactPhoneNorm, $expiresAt) {
                        DB::table('bookings')->insert([
                            'id' => $id,
                            'branch_id' => $branchId,
                            'booking_no' => $bookingNo,
                            'scheduled_start' => Carbon::parse($request->input('scheduled_start')),
                            'scheduled_end' => Carbon::parse($request->input('scheduled_end')),
                            'status' => 'pending',
                            'source' => 'web',
                            'contact_name' => $request->input('contact_name'),
                            'contact_phone' => $contactPhoneNorm,
                            'contact_vehicle' => $request->input('contact_vehicle'),
                            'expires_at' => $expiresAt,
                            'consent_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                );

                // Insert booking_services
                $serviceIds = $request->input('service_ids', []);
                foreach ($serviceIds as $serviceId) {
                    DB::table('booking_services')->insert([
                        'id' => (string) Str::uuid(),
                        'booking_id' => $id,
                        'service_id' => $serviceId,
                    ]);
                }

                return $id;
            });

            // Simpan response idempotency
            if ($idempotencyKey) {
                DB::table('idempotency_keys')->insert([
                    'id' => (string) Str::uuid(),
                    'endpoint' => 'public.bookings.store',
                    'key' => $idempotencyKey,
                    'request_hash' => null,
                    'response' => json_encode([
                        'booking_no' => $bookingNo,
                        'status' => 'pending',
                    ]),
                    'status_code' => 201,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'booking_no' => $bookingNo,
                'status' => 'pending',
            ], 201);

        } catch (QueryException $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'KAPASITAS_PENUH')) {
                return response()->json([
                    'code' => 'KAPASITAS_PENUH',
                    'message' => 'Slot ini sudah penuh. Silakan pilih slot lain.',
                ], 409);
            }

            return response()->json([
                'code' => 'TERJADI_KESALAHAN',
                'message' => 'Terjadi kesalahan saat membuat booking. Silakan coba lagi.',
            ], 500);
        }
    }
}
