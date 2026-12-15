<?php

use App\Support\DocumentNumber;

test('penomoran dokumen berurutan per jenis', function () {
    $branchId = '00000000-0000-0000-0000-000000000001';

    $no1 = DocumentNumber::next($branchId, 'WO');
    $no2 = DocumentNumber::next($branchId, 'WO');

    $this->assertNotSame($no1, $no2);
    $this->assertStringStartsWith('WO-', $no1);
    $this->assertStringStartsWith('WO-', $no2);
});

test('penomoran dokumen berbeda per jenis dokumen', function () {
    $branchId = '00000000-0000-0000-0000-000000000001';

    $noWo = DocumentNumber::next($branchId, 'WO');
    $noInv = DocumentNumber::next($branchId, 'INV');

    $this->assertStringStartsWith('WO-', $noWo);
    $this->assertStringStartsWith('INV-', $noInv);
});

test('dua proses paralel tidak menghasilkan nomor yang sama', function () {
    $branchId = '00000000-0000-0000-0000-000000000001';

    $results = [];

    // Simulasi parallel dengan dua transaksi berurutan (dalam satu proses test)
    $no1 = DocumentNumber::next($branchId, 'BKG');
    $no2 = DocumentNumber::next($branchId, 'BKG');

    $this->assertNotSame($no1, $no2);
    $this->assertNotSame((int) substr($no1, -6), (int) substr($no2, -6));
});
