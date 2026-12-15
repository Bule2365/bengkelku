<?php

use App\Support\Captcha\LocalCaptchaVerifier;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

test('LocalCaptchaVerifier menerima token non-kosong', function () {
    $verifier = new LocalCaptchaVerifier;

    $this->assertTrue($verifier->verify('token-abc123', '127.0.0.1'));
    $this->assertTrue($verifier->verify('verifikasi-captcha', '10.0.0.1'));
});

test('LocalCaptchaVerifier menolak token kosong', function () {
    $verifier = new LocalCaptchaVerifier;

    $this->assertFalse($verifier->verify('', '127.0.0.1'));
});

test('Settings membaca jam buka mingguan per hari', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'hours.weekly',
        'value' => json_encode([
            'mon' => ['open' => '08:00', 'close' => '17:00'],
            'tue' => ['open' => '08:00', 'close' => '17:00'],
            'wed' => ['open' => '08:00', 'close' => '17:00'],
            'thu' => ['open' => '08:00', 'close' => '17:00'],
            'fri' => ['open' => '08:00', 'close' => '17:00'],
            'sat' => ['open' => '08:00', 'close' => '14:00'],
            'sun' => null,
        ]),
        'description' => 'Jam buka mingguan',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame(['open' => '08:00', 'close' => '17:00'], $settings->businessHours('mon'));
    $this->assertSame(['open' => '08:00', 'close' => '14:00'], $settings->businessHours('sat'));
    $this->assertNull($settings->businessHours('sun'));
    $this->assertNull($settings->businessHours('fri2')); // hari tidak valid
});

test('Settings membaca kapasitas slot', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'capacity.max_per_slot',
        'value' => json_encode(3),
        'description' => 'Maks kendaraan per slot',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'capacity.slot_minutes',
        'value' => json_encode(60),
        'description' => 'Durasi slot',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame(3, $settings->capacityMaxPerSlot());
    $this->assertSame(60, $settings->capacitySlotMinutes());
});

test('Settings max pending per phone bawaan', function () {
    $branch = '00000000-0000-0000-0000-000000000002';

    $settings = Settings::forBranch($branch);

    $this->assertSame(2, $settings->maxPendingPerPhone());
});

test('Settings public whatsapp number', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'public.whatsapp_number',
        'value' => json_encode('628123456789'),
        'description' => 'WhatsApp publik',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame('628123456789', $settings->publicWhatsappNumber());
});

test('Settings public whatsapp number kosong default', function () {
    $branch = '00000000-0000-0000-0000-000000000003';

    $settings = Settings::forBranch($branch);

    $this->assertSame('', $settings->publicWhatsappNumber());
});
