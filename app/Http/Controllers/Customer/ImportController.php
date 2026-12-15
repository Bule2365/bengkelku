<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Customer\Models\VehicleOwnershipHistory;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\Phone;
use App\Support\PlateNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function importCustomers(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.create'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $branchId = auth()->user()->branch_id;
        $file = $request->file('file');
        $path = $file->getRealPath();

        // Baca semua baris dan validasi dulu (all-or-nothing)
        $rows = [];
        $errors = [];
        $lineNumber = 0;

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

                $rowNum = $lineNumber + 1; // +1 for header

                if (empty($rowData['nama'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'nama', 'pesan' => 'Nama wajib diisi.'];
                }
                if (empty($rowData['telepon'])) {
                    $errors[] = ['baris' => $rowNum, 'kolom' => 'telepon', 'pesan' => 'Telepon wajib diisi.'];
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
        $duplicatePhones = [];

        DbContext::transaction(
            auth()->user()->id,
            'Impor pelanggan dari CSV',
            $request->ip(),
            function () use (&$imported, &$duplicatePhones, $branchId, $rows) {
                foreach ($rows as $row) {
                    $data = $row['data'];
                    $phone = Phone::normalize($data['telepon'])->value;

                    // Cek duplikat telepon (peringatan, tidak blokir, lewati)
                    $exists = Customer::where('branch_id', $branchId)
                        ->where('phone', $phone)
                        ->first();

                    if ($exists) {
                        $duplicatePhones[] = $data['nama'].' ('.$phone.')';

                        continue;
                    }

                    $customer = Customer::create([
                        'branch_id' => $branchId,
                        'name' => $data['nama'],
                        'phone' => $phone,
                        'email' => $data['email'] ?? null,
                        'address' => $data['alamat'] ?? null,
                        'consent_at' => isset($data['consent_at']) && $data['consent_at'] !== '' ? now() : null,
                        'consent_channel' => $data['consent_channel'] ?? null,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $imported++;

                    // Kendaraan opsional
                    if (! empty($data['nomor_polisi'])) {
                        try {
                            $plate = PlateNumber::normalize($data['nomor_polisi'])->value;
                            $vehicle = Vehicle::create([
                                'branch_id' => $branchId,
                                'customer_id' => $customer->id,
                                'plate_number' => $plate,
                                'brand' => $data['merek'] ?? null,
                                'model' => $data['model'] ?? null,
                                'year' => ! empty($data['tahun']) ? (int) $data['tahun'] : null,
                                'vehicle_type' => $data['jenis'] ?? 'mobil',
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);

                            VehicleOwnershipHistory::create([
                                'id' => (string) Str::uuid(),
                                'vehicle_id' => $vehicle->id,
                                'customer_id' => $vehicle->customer_id,
                                'from_date' => now()->toDateString(),
                            ]);
                        } catch (\InvalidArgumentException $e) {
                            // Nomor polisi invalid, lewati kendaraan
                        }
                    }
                }
            }
        );

        $message = "$imported pelanggan berhasil diimpor.";
        if (! empty($duplicatePhones)) {
            $message .= ' Telepon duplikat dilewati: '.implode(', ', array_slice($duplicatePhones, 0, 5));
            if (count($duplicatePhones) > 5) {
                $message .= ' dan '.(count($duplicatePhones) - 5).' lainnya.';
            }
        }

        return redirect()->route('customers.index')->with('success', $message);
    }
}
