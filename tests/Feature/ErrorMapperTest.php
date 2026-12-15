<?php

use App\Support\ErrorMapper;
use Illuminate\Database\QueryException;

test('ErrorMapper memetakan semua 16 kode galat dari skema', function () {
    $mapper = new ErrorMapper;

    $kodeDiharapkan = [
        'ALASAN_WAJIB', 'DATA_TIDAK_DAPAT_DIUBAH', 'ESTIMASI_TERKUNCI',
        'HAPUS_DITOLAK', 'INVOICE_BATAL', 'INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH',
        'KAPASITAS_PENUH', 'PEMBAYARAN_MASIH_ADA', 'PEMBAYARAN_MELEBIHI_TAGIHAN',
        'PENOLAKAN_WAJIB_DICATAT', 'PERSETUJUAN_WAJIB', 'RESERVASI_MELEBIHI_STOK',
        'STOK_TIDAK_CUKUP', 'TRANSISI_STATUS_DITOLAK', 'WO_BELUM_SELESAI', 'WO_TERKUNCI',
    ];

    foreach ($kodeDiharapkan as $kode) {
        $e = new Exception("{$kode}: pesan uji");
        $result = $mapper->map($e);
        $this->assertNotNull($result, "Kode {$kode} harus dipetakan");
        $this->assertSame($kode, $result->code());
    }
});

test('ErrorMapper mengembalikan HTTP status yang benar', function () {
    $mapper = new ErrorMapper;

    $testCases = [
        'KAPASITAS_PENUH' => 409,
        'TRANSISI_STATUS_DITOLAK' => 409,
        'ALASAN_WAJIB' => 422,
        'PERSETUJUAN_WAJIB' => 409,
        'DATA_TIDAK_DAPAT_DIUBAH' => 500,
        'HAPUS_DITOLAK' => 405,
        'PEMBAYARAN_MELEBIHI_TAGIHAN' => 422,
    ];

    foreach ($testCases as $kode => $status) {
        $e = new Exception("{$kode}: pesan uji");
        $result = $mapper->map($e);
        $this->assertSame($status, $result->httpStatus, "HTTP status untuk {$kode} harus {$status}");
    }
});

test('ErrorMapper memetakan SQLSTATE 23505 (unique violation)', function () {
    $mapper = new ErrorMapper;
    $previous = new Exception('duplicate key');
    $e = new QueryException('pgsql', 'query', [], $previous);
    // Override code to simulate SQLSTATE 23505
    $ref = new ReflectionClass($e);
    $prop = $ref->getProperty('code');
    $prop->setAccessible(true);
    $prop->setValue($e, '23505');

    $result = $mapper->map($e);
    $this->assertNotNull($result);
    $this->assertSame('DATA_SUDAH_ADA', $result->code());
    $this->assertSame(409, $result->httpStatus);
});

test('ErrorMapper mengembalikan null untuk galat yang tidak diketahui', function () {
    $mapper = new ErrorMapper;
    $result = $mapper->map(new Exception('galat tidak diketahui'));
    $this->assertNull($result);
});
