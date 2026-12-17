<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $keys = [
            [
                'branch_id' => '00000000-0000-0000-0000-000000000001',
                'key' => 'approval.stock_adjustment_value',
                'value' => json_encode(500000),
                'description' => 'Ambang nilai penyesuaian stok yang butuh persetujuan Owner',
            ],
            [
                'branch_id' => '00000000-0000-0000-0000-000000000001',
                'key' => 'approval.opname_diff_percent',
                'value' => json_encode(5),
                'description' => 'Ambang persentase selisih opname yang butuh persetujuan Owner',
            ],
            [
                'branch_id' => '00000000-0000-0000-0000-000000000001',
                'key' => 'approval.invoice_discount_value',
                'value' => json_encode(100000),
                'description' => 'Ambang diskon invoice yang butuh persetujuan Owner',
            ],
        ];

        foreach ($keys as $key) {
            DB::statement(
                'INSERT INTO workshop_settings (branch_id, key, value, description, created_at, updated_at)
                 VALUES (?, ?, ?, ?, now(), now())
                 ON CONFLICT (branch_id, key) DO NOTHING',
                [
                    $key['branch_id'],
                    $key['key'],
                    $key['value'],
                    $key['description'],
                ]
            );
        }
    }

    public function down(): void
    {
        // Tidak ada down: data pengaturan tidak di-rollback
    }
};
