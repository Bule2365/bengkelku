<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Sparepart;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockImportController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.create'), 403);

        return view('inventory.import');
    }

    public function store(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.create'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'type' => ['required', 'string', 'in:master,opening'],
        ]);

        $branchId = auth()->user()->branch_id;
        $user = auth()->user();
        $type = $request->input('type');
        $file = $request->file('file');
        $path = $file->getRealPath();

        // Baca semua baris dan validasi dulu (all-or-nothing)
        $rows = [];
        $errors = [];
        $lineNumber = 0;
        $seenSkus = [];

        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle);
            if ($header === false) {
                return back()->withErrors(['file' => 'Berkas CSV kosong atau tidak valid.']);
            }

            $header = array_map(fn ($h) => trim(strtolower((string) $h)), $header ?? []);

            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;
                $rowData = array_combine($header, array_map(fn ($v) => trim((string) $v), $row));

                if (! $rowData) {
                    continue;
                }

                $rowNum = $lineNumber + 1;

                // Validasi SKU
                if (empty($rowData['sku'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'sku', 'pesan' => 'SKU wajib diisi.'];
                } else {
                    $sku = strtoupper($rowData['sku']);
                    if (isset($seenSkus[$sku])) {
                        $errors[] = ['baris' => $rowNum, 'kolom' => 'sku', 'pesan' => 'SKU duplikat dalam berkas: '.$sku.'.'];
                    }
                    $seenSkus[$sku] = $rowNum;
                }

                if (empty($rowData['nama'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'nama', 'pesan' => 'Nama wajib diisi.'];
                }

                if (! empty($rowData['harga_beli']) && ! is_numeric($rowData['harga_beli'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'harga_beli', 'pesan' => 'Harga beli harus angka.'];
                }

                if (! empty($rowData['harga_jual']) && ! is_numeric($rowData['harga_jual'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'harga_jual', 'pesan' => 'Harga jual harus angka.'];
                }

                if ($type === 'opening') {
                    if (! empty($rowData['qty']) && ! is_numeric($rowData['qty'])) {
                        $errors[] = ['baris' => $rowNum, 'kolom' => 'qty', 'pesan' => 'Qty stok awal harus angka.'];
                    }
                }

                $rows[] = [
                    'line' => $rowNum,
                    'data' => $rowData,
                ];
            }

            fclose($handle);
        }

        if (! empty($errors)) {
            return back()->withErrors(['import' => 'Terdapat '.count($errors).' galat validasi. Tidak ada data yang ditulis.'])
                ->with('import_errors', $errors)
                ->withInput();
        }

        // Semua valid, tulis dalam satu transaksi
        $imported = 0;
        DbContext::transaction(
            $user->id,
            'Impor '.$type.' sparepart dari CSV',
            $request->ip(),
            function () use ($type, $branchId, $user, $rows, &$imported) {
                $importBatchId = (string) Str::uuid();

                foreach ($rows as $row) {
                    $data = $row['data'];
                    $sku = strtoupper($data['sku']);

                    // Cek SKU sudah ada di database
                    $exists = Sparepart::where('branch_id', $branchId)
                        ->where('sku', $sku)
                        ->first();

                    if ($exists) {
                        continue; // Lewati SKU yang sudah ada
                    }

                    Sparepart::create([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $branchId,
                        'sku' => $sku,
                        'name' => $data['nama'],
                        'category_id' => null,
                        'brand' => $data['merek'] ?? null,
                        'spec' => null,
                        'uom' => $data['satuan'] ?? 'pcs',
                        'cost_price' => ! empty($data['harga_beli']) ? (int) $data['harga_beli'] : 0,
                        'sell_price' => ! empty($data['harga_jual']) ? (int) $data['harga_jual'] : 0,
                        'location' => $data['lokasi'] ?? null,
                        'min_stock' => ! empty($data['stok_minimum']) ? (float) $data['stok_minimum'] : 0,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $imported++;

                    // Jika impor stok awal, buat mutasi opening
                    if ($type === 'opening' && ! empty($data['qty']) && (float) $data['qty'] > 0) {
                        DB::table('stock_movements')->insert([
                            'id' => (string) Str::uuid(),
                            'branch_id' => $branchId,
                            'sparepart_id' => Sparepart::where('branch_id', $branchId)
                                ->where('sku', $sku)
                                ->value('id'),
                            'movement_type' => 'opening',
                            'direction' => 1,
                            'qty' => (float) $data['qty'],
                            'unit_cost' => ! empty($data['harga_beli']) ? (int) $data['harga_beli'] : 0,
                            'ref_type' => 'opening_import',
                            'ref_id' => $importBatchId,
                            'reason' => 'Stok awal dari impor',
                            'created_at' => now(),
                            'created_by' => $user->id,
                        ]);
                    }
                }
            }
        );

        $message = "$imported sparepart berhasil diimpor.";
        if ($type === 'opening') {
            $message .= ' Stok awal telah dicatat sebagai mutasi opening.';
        }

        return redirect()->route('inventory.index')->with('success', $message);
    }
}
