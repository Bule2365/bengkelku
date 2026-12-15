<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\QueryException;

class ErrorMapper
{
    /** @var array<string, array{httpStatus: int, message: string}> */
    protected array $map = [
        'KAPASITAS_PENUH' => ['httpStatus' => 409, 'message' => 'Slot ini sudah penuh. Silakan pilih slot lain.'],
        'TRANSISI_STATUS_DITOLAK' => ['httpStatus' => 409, 'message' => 'Perubahan status ini tidak diizinkan dari status saat ini.'],
        'ALASAN_WAJIB' => ['httpStatus' => 422, 'message' => 'Alasan wajib diisi untuk aksi ini.'],
        'PERSETUJUAN_WAJIB' => ['httpStatus' => 409, 'message' => 'Catat persetujuan atau penolakan pelanggan terlebih dahulu.'],
        'PENOLAKAN_WAJIB_DICATAT' => ['httpStatus' => 409, 'message' => 'Catat persetujuan atau penolakan pelanggan terlebih dahulu.'],
        'ESTIMASI_TERKUNCI' => ['httpStatus' => 409, 'message' => 'Estimasi sudah dikirim. Buat revisi untuk mengubahnya.'],
        'WO_TERKUNCI' => ['httpStatus' => 409, 'message' => 'Work order sudah ditagih dan tidak dapat diubah.'],
        'WO_BELUM_SELESAI' => ['httpStatus' => 409, 'message' => 'Invoice hanya dapat dibuat dari work order yang sudah selesai.'],
        'STOK_TIDAK_CUKUP' => ['httpStatus' => 409, 'message' => 'Stok tidak mencukupi.'],
        'RESERVASI_MELEBIHI_STOK' => ['httpStatus' => 409, 'message' => 'Stok tidak mencukupi.'],
        'PEMBAYARAN_MELEBIHI_TAGIHAN' => ['httpStatus' => 422, 'message' => 'Jumlah melebihi sisa tagihan.'],
        'INVOICE_BATAL' => ['httpStatus' => 409, 'message' => 'Invoice sudah dibatalkan.'],
        'PEMBAYARAN_MASIH_ADA' => ['httpStatus' => 409, 'message' => 'Batalkan (void) pembayaran terlebih dahulu.'],
        'INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH' => ['httpStatus' => 409, 'message' => 'Invoice yang sudah terbit tidak dapat diubah. Batalkan lalu terbitkan ulang.'],
        'HAPUS_DITOLAK' => ['httpStatus' => 405, 'message' => 'Data yang sudah bertransaksi tidak dapat dihapus. Nonaktifkan saja.'],
        'ITEM_BELUM_SELESAI' => ['httpStatus' => 422, 'message' => 'Masih ada item pekerjaan yang belum selesai.'],
        'PEMAKAIAN_BELUM_TERCATAT' => ['httpStatus' => 422, 'message' => 'Pemakaian sparepart belum tercatat untuk semua item.'],
        'DATA_TIDAK_DAPAT_DIUBAH' => ['httpStatus' => 500, 'message' => 'Terjadi kesalahan sistem.'],
    ];

    public function map(\Throwable $e): ?DomainError
    {
        if ($e instanceof DomainError) {
            return $e;
        }

        if ($e instanceof QueryException) {
            $sqlstate = $e->getCode();

            if ($sqlstate === '23505') {
                return new DomainError('DATA_SUDAH_ADA', 'Data sudah ada (misalnya nomor polisi atau SKU).', 409);
            }

            if ($sqlstate === '23514') {
                return new DomainError('DATA_TIDAK_MEMENUHI_ATURAN', 'Data tidak memenuhi aturan.', 422);
            }
        }

        $message = $e->getMessage();

        if (preg_match('/^([A-Z_]+):/', $message, $matches)) {
            $code = $matches[1];
            if (isset($this->map[$code])) {
                $info = $this->map[$code];

                return new DomainError($code, $info['message'], $info['httpStatus']);
            }
        }

        return null;
    }
}
