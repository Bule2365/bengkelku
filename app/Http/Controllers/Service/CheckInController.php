<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Service\Models\Intake;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckInController extends Controller
{
    protected Authorizer $authorizer;

    protected DocumentNumber $documentNumber;

    public function __construct(Authorizer $authorizer, DocumentNumber $documentNumber)
    {
        $this->authorizer = $authorizer;
        $this->documentNumber = $documentNumber;
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'intake.create'), 403);

        $branchId = auth()->user()->branch_id;
        $customers = Customer::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('service.checkin.create', compact('customers'));
    }

    public function store(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'intake.create'), 403);

        $request->validate([
            'booking_id' => ['nullable', 'uuid'],
            'customer_id' => ['nullable', 'uuid'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string'],
            'vehicle_id' => ['nullable', 'uuid'],
            'plate_number' => ['nullable', 'string'],
            'vehicle_brand' => ['nullable', 'string', 'max:100'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'vehicle_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'vehicle_type' => ['nullable', 'string', 'in:mobil,motor,lainnya'],
            'odometer' => ['required', 'integer', 'min:0'],
            'complaint_note' => ['required', 'string'],
            'condition_note' => ['nullable', 'string'],
            'is_walkin' => ['boolean'],
        ]);

        $user = auth()->user();
        $branchId = $user->branch_id;

        DbContext::transaction(
            $user->id,
            'Check-in kendaraan dan buat WO Draft',
            $request->ip(),
            function () use ($request, $branchId, $user) {
                // Resolve customer
                $customerId = $request->input('customer_id');
                if (! $customerId && $request->input('customer_name') && $request->input('customer_phone')) {
                    $phone = Phone::normalize($request->input('customer_phone'))->value;
                    $customer = Customer::where('branch_id', $branchId)
                        ->where('phone', $phone)
                        ->first();

                    if (! $customer) {
                        $customer = Customer::create([
                            'id' => (string) Str::uuid(),
                            'branch_id' => $branchId,
                            'name' => $request->input('customer_name'),
                            'phone' => $phone,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $customerId = $customer->id;
                }

                // Resolve vehicle
                $vehicleId = $request->input('vehicle_id');
                if (! $vehicleId && $request->input('plate_number')) {
                    $plate = strtoupper(preg_replace('/\s+/', '', $request->input('plate_number')));
                    $vehicle = Vehicle::where('branch_id', $branchId)
                        ->where('plate_number', $plate)
                        ->first();

                    if (! $vehicle) {
                        $vehicle = Vehicle::create([
                            'id' => (string) Str::uuid(),
                            'branch_id' => $branchId,
                            'customer_id' => $customerId,
                            'plate_number' => $plate,
                            'brand' => $request->input('vehicle_brand'),
                            'model' => $request->input('vehicle_model'),
                            'year' => $request->input('vehicle_year'),
                            'vehicle_type' => $request->input('vehicle_type', 'mobil'),
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $vehicleId = $vehicle->id;
                }

                // Create intake
                $intake = Intake::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'booking_id' => $request->input('booking_id'),
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'odometer' => (int) $request->input('odometer'),
                    'complaint_note' => $request->input('complaint_note'),
                    'condition_note' => $request->input('condition_note'),
                    'received_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Update vehicle last_odometer
                Vehicle::where('id', $vehicleId)
                    ->update(['last_odometer' => (int) $request->input('odometer'), 'updated_at' => now()]);

                // If from booking, transition booking to checked_in
                if ($request->input('booking_id')) {
                    DB::table('bookings')
                        ->where('id', $request->input('booking_id'))
                        ->update(['status' => 'checked_in', 'updated_at' => now()]);

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'entity_type' => 'booking',
                        'entity_id' => $request->input('booking_id'),
                        'from_status' => 'confirmed',
                        'to_status' => 'checked_in',
                        'changed_at' => now(),
                        'changed_by' => $user->id,
                        'reason' => 'Check-in dari booking',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Create WO Draft
                $woNo = $this->documentNumber->next($branchId, 'WO');
                WorkOrder::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'wo_no' => $woNo,
                    'intake_id' => $intake->id,
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('service.work-orders.index')->with('success', 'Check-in berhasil. WO Draft telah dibuat.');
    }
}
