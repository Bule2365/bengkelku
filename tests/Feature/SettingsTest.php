<?php

use App\Support\Settings;
use Illuminate\Support\Facades\DB;

test('Settings membaca nilai integer dengan aman dan default bila kunci hilang', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'capacity.max_per_slot',
        'value' => json_encode(3),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame(3, $settings->capacityMaxPerSlot());
    $this->assertSame(0, Settings::forBranch('00000000-0000-0000-0000-000000000002')->capacityMaxPerSlot());
});

test('Settings membaca jam buka mingguan dan hari spesifik', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'hours.weekly',
        'value' => json_encode([
            'mon' => ['open' => '08:00', 'close' => '17:00'],
            'sun' => null,
        ]),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame(['open' => '08:00', 'close' => '17:00'], $settings->businessHours('mon'));
    $this->assertNull($settings->businessHours('sun'));
    $this->assertNull($settings->businessHours('fri'));
});

test('Settings mengembalikan template inspeksi dan nomor WhatsApp publik', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'inspection.template',
        'value' => json_encode(['Rem', 'Oli mesin']),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'public.whatsapp_number',
        'value' => json_encode('628123456789'),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);

    $this->assertSame(['Rem', 'Oli mesin'], $settings->inspectionTemplate());
    $this->assertSame('628123456789', $settings->publicWhatsappNumber());
});
