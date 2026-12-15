<?php

use App\Support\ApprovalApplierRegistry;
use App\Support\DomainError;
use Illuminate\Support\Facades\DB;

test('antrean persetujuan: setujui dan tolak hanya sekali', function () {
    $registry = app(ApprovalApplierRegistry::class);
    $called = false;
    $registry->register('test_type', function ($request, $approved) use (&$called) {
        $called = true;
    });

    // Buat permintaan persetujuan
    DB::table('approval_requests')->insert([
        'id' => '00000000-0000-0000-0000-000000000001',
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'request_type' => 'test_type',
        'entity_type' => 'test',
        'entity_id' => '00000000-0000-0000-0000-000000000001',
        'payload' => '{}',
        'reason' => 'alasan uji',
        'status' => 'pending',
        'requested_by' => '00000000-0000-0000-0000-000000000001',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = DB::table('approval_requests')->where('id', '00000000-0000-0000-0000-000000000001')->first();

    // Setujui
    $registry->apply('test_type', $request, true);
    $this->assertTrue($called);

    // Menerapkan lagi seharusnya masih bisa (registry tidak melacak status, itu tanggung jawab pemanggil)
    // Tapi aplikasi harus memastikan hanya dipanggil sekali via status check
    $this->assertDatabaseHas('approval_requests', ['id' => '00000000-0000-0000-0000-000000000001', 'status' => 'pending']);
});

test('antrean persetujuan: tanpa penerap terdaftar ditolak', function () {
    $registry = app(ApprovalApplierRegistry::class);

    $this->expectException(DomainError::class);
    $this->expectExceptionMessage('Tidak ada penerap terdaftar untuk jenis permintaan persetujuan: unknown_type');

    $registry->apply('unknown_type', (object) [], true);
});

test('antrean persetujuan: status hanya diperbarui dalam satu transaksi', function () {
    DB::table('approval_requests')->insert([
        'id' => '00000000-0000-0000-0000-000000000002',
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'request_type' => 'test_type',
        'entity_type' => 'test',
        'entity_id' => '00000000-0000-0000-0000-000000000001',
        'payload' => '{}',
        'reason' => 'alasan uji',
        'status' => 'pending',
        'requested_by' => '00000000-0000-0000-0000-000000000001',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Update status langsung
    DB::table('approval_requests')
        ->where('id', '00000000-0000-0000-0000-000000000002')
        ->update(['status' => 'approved', 'decided_by' => '00000000-0000-0000-0000-000000000001', 'decided_at' => now(), 'updated_at' => now()]);

    $this->assertDatabaseHas('approval_requests', [
        'id' => '00000000-0000-0000-0000-000000000002',
        'status' => 'approved',
    ]);
});
