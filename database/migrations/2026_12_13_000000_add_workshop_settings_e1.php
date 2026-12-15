<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $branches = DB::table('branches')->pluck('id');

        $settings = [
            [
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
                'description' => 'Jam buka mingguan per hari; null = tutup',
            ],
            [
                'key' => 'inspection.template',
                'value' => json_encode(['Rem', 'Oli mesin', 'Ban', 'Aki', 'Lampu', 'AC', 'Suspensi']),
                'description' => 'Daftar periksa inspeksi awal (N-10)',
            ],
            [
                'key' => 'public.whatsapp_number',
                'value' => json_encode(''),
                'description' => 'Nomor WhatsApp untuk tautan wa.me di halaman publik',
            ],
            [
                'key' => 'booking.max_pending_per_phone',
                'value' => json_encode(2),
                'description' => 'Maksimal booking Pending aktif per nomor telepon (FR-BKG-10)',
            ],
        ];

        foreach ($branches as $branchId) {
            foreach ($settings as $setting) {
                DB::statement(
                    'INSERT INTO workshop_settings (branch_id, key, value, description, created_at, updated_at)
                     VALUES (?, ?, ?, ?, now(), now())
                     ON CONFLICT (branch_id, key) DO NOTHING',
                    [$branchId, $setting['key'], $setting['value'], $setting['description']]
                );
            }
        }
    }

    public function down(): void
    {
        // Tidak ada down: data pengaturan tidak boleh di-rollback setelah baseline.
    }
};
