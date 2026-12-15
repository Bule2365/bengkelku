<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\VehicleRequest;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Customer\Models\VehicleOwnershipHistory;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\PlateNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VehicleController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.create'), 403);

        $customerId = $request->input('customer_id');
        $customer = Customer::find($customerId);
        abort_unless($customer && $customer->branch_id === auth()->user()->branch_id, 403);

        return view('vehicle.create', compact('customer'));
    }

    public function store(VehicleRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.create'), 403);

        $branchId = auth()->user()->branch_id;
        $normalizedPlate = PlateNumber::normalize($request->input('plate_number'))->value;

        DbContext::transaction(
            auth()->user()->id,
            'Menambahkan kendaraan baru',
            request()->ip(),
            function () use ($request, $branchId, $normalizedPlate) {
                $vehicle = Vehicle::create([
                    'branch_id' => $branchId,
                    'customer_id' => $request->input('customer_id'),
                    'plate_number' => $normalizedPlate,
                    'brand' => $request->input('brand'),
                    'model' => $request->input('model'),
                    'year' => $request->input('year'),
                    'vehicle_type' => $request->input('vehicle_type', 'mobil'),
                    'vin' => $request->input('vin'),
                    'last_odometer' => $request->input('last_odometer'),
                    'is_active' => true,
                ]);

                // Buat riwayat kepemilikan awal
                VehicleOwnershipHistory::create([
                    'vehicle_id' => $vehicle->id,
                    'customer_id' => $request->input('customer_id'),
                    'from_date' => now()->toDateString(),
                ]);
            }
        );

        return redirect()->route('customers.show', $request->input('customer_id'))
            ->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.update'), 403);

        if ($vehicle->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        return view('vehicle.edit', compact('vehicle'));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.update'), 403);

        if ($vehicle->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $normalizedPlate = PlateNumber::normalize($request->input('plate_number'))->value;

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah data kendaraan',
            request()->ip(),
            function () use ($vehicle, $request, $normalizedPlate) {
                $vehicle->update([
                    'plate_number' => $normalizedPlate,
                    'brand' => $request->input('brand'),
                    'model' => $request->input('model'),
                    'year' => $request->input('year'),
                    'vehicle_type' => $request->input('vehicle_type', 'mobil'),
                    'vin' => $request->input('vin'),
                    'last_odometer' => $request->input('last_odometer'),
                ]);
            }
        );

        return redirect()->route('customers.show', $vehicle->customer_id)
            ->with('success', 'Kendaraan berhasil diubah.');
    }

    public function deactivate(Request $request, Vehicle $vehicle)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.delete'), 403);

        if ($vehicle->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        DbContext::transaction(
            auth()->user()->id,
            'Menonaktifkan kendaraan',
            request()->ip(),
            function () use ($vehicle) {
                $vehicle->update(['is_active' => false]);
            }
        );

        return redirect()->route('customers.show', $vehicle->customer_id)
            ->with('success', 'Kendaraan berhasil dinonaktifkan.');
    }

    public function transfer(Request $request, Vehicle $vehicle)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'vehicle.update'), 403);

        if ($vehicle->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $newCustomerId = $request->input('new_customer_id');
        $newCustomer = Customer::where('id', $newCustomerId)
            ->where('branch_id', $vehicle->branch_id)
            ->where('is_active', true)
            ->first();

        abort_unless($newCustomer, 404);

        DbContext::transaction(
            auth()->user()->id,
            'Pindah pemilik kendaraan',
            request()->ip(),
            function () use ($vehicle, $newCustomer, $request) {
                // Tutup baris riwayat lama
                VehicleOwnershipHistory::where('vehicle_id', $vehicle->id)
                    ->whereNull('to_date')
                    ->update(['to_date' => now()->toDateString()]);

                // Buat baris riwayat baru
                VehicleOwnershipHistory::create([
                    'id' => (string) Str::uuid(),
                    'vehicle_id' => $vehicle->id,
                    'customer_id' => $newCustomer->id,
                    'from_date' => now()->toDateString(),
                    'to_date' => null,
                ]);

                // Ubah pemilik kendaraan
                $vehicle->update(['customer_id' => $newCustomer->id]);

                // Audit log
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'occurred_at' => now(),
                    'user_id' => auth()->user()->id,
                    'action' => 'transfer_ownership',
                    'entity_type' => 'vehicles',
                    'entity_id' => $vehicle->id,
                    'old_value' => json_encode(['customer_id' => $vehicle->getOriginal('customer_id')]),
                    'new_value' => json_encode(['customer_id' => $newCustomer->id]),
                    'reason' => $request->input('reason', 'Pindah pemilik kendaraan'),
                    'ip_address' => null,
                ]);
            }
        );

        return redirect()->route('customers.show', $newCustomer->id)
            ->with('success', 'Pemilik kendaraan berhasil dipindahkan.');
    }
}
