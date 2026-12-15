<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CustomerRequest;
use App\Modules\Customer\DTO\CustomerVisibility;
use App\Modules\Customer\Models\Customer;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\Phone;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $canView = $this->authorizer->can($user, 'customer.view');
        $restriction = $this->authorizer->restriction($user, 'customer.view');
        $isMekanik = $restriction === 'assigned_wo_name_vehicle_only';

        abort_unless($canView, 403);

        $search = $request->input('search', '');
        $branchId = $user->branch_id;

        $query = Customer::where('branch_id', $branchId)
            ->where('is_active', true);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', '%'.$search.'%')
                    ->orWhere('phone', 'LIKE', '%'.$search.'%');
            });
        }

        $customers = $query->orderBy('name')->get();

        if ($isMekanik) {
            // Mekanik: only customers with vehicles on WO assigned to them
            $visible = [];
            foreach ($customers as $customer) {
                $visible[] = CustomerVisibility::fromCustomer($customer, true);
            }

            return view('customer.index', compact('customers', 'search', 'isMekanik', 'visible'));
        }

        return view('customer.index', compact('customers', 'search', 'isMekanik'));
    }

    public function show(Customer $customer)
    {
        $user = auth()->user();
        abort_unless($this->authorizer->can($user, 'customer.view'), 403);

        if ($customer->branch_id !== $user->branch_id) {
            abort(403);
        }

        $restriction = $this->authorizer->restriction($user, 'customer.view');
        $isMekanik = $restriction === 'assigned_wo_name_vehicle_only';

        $vehicles = $customer->vehicles;

        if ($isMekanik) {
            $visibility = CustomerVisibility::fromCustomer($customer, true);

            return view('customer.show', compact('customer', 'vehicles', 'visibility', 'isMekanik'));
        }

        return view('customer.show', compact('customer', 'vehicles', 'isMekanik'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.create'), 403);

        return view('customer.create');
    }

    public function store(CustomerRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.create'), 403);

        $normalizedPhone = Phone::normalize($request->input('phone'))->value;

        // Cek duplikat telepon (peringatan, bukan blokir)
        $existing = Customer::where('branch_id', auth()->user()->branch_id)
            ->where('phone', $normalizedPhone)
            ->first();

        DbContext::transaction(
            auth()->user()->id,
            'Membuat pelanggan baru',
            request()->ip(),
            function () use ($request, $normalizedPhone) {
                Customer::create([
                    'branch_id' => auth()->user()->branch_id,
                    'name' => $request->input('name'),
                    'phone' => $normalizedPhone,
                    'email' => $request->input('email'),
                    'address' => $request->input('address'),
                    'consent_at' => $request->boolean('consent_at') ? now() : null,
                    'consent_channel' => $request->input('consent_channel'),
                    'is_active' => true,
                ]);
            }
        );

        if ($existing) {
            return redirect()->route('customers.index')
                ->with('warning', 'Telepon sudah terdaftar pada pelanggan lain: '.$existing->name);
        }

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil dibuat.');
    }

    public function edit(Customer $customer)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.update'), 403);

        if ($customer->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        return view('customer.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.update'), 403);

        if ($customer->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $normalizedPhone = Phone::normalize($request->input('phone'))->value;

        $existing = Customer::where('branch_id', auth()->user()->branch_id)
            ->where('phone', $normalizedPhone)
            ->where('id', '<>', $customer->id)
            ->first();

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah data pelanggan',
            request()->ip(),
            function () use ($customer, $request, $normalizedPhone) {
                $customer->update([
                    'name' => $request->input('name'),
                    'phone' => $normalizedPhone,
                    'email' => $request->input('email'),
                    'address' => $request->input('address'),
                    'consent_at' => $request->boolean('consent_at') ? now() : null,
                    'consent_channel' => $request->input('consent_channel'),
                ]);
            }
        );

        if ($existing) {
            return back()->with('warning', 'Telepon sudah terdaftar pada pelanggan lain: '.$existing->name);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Pelanggan berhasil diubah.');
    }

    public function deactivate(Request $request, Customer $customer)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'customer.delete'), 403);

        if ($customer->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        DbContext::transaction(
            auth()->user()->id,
            'Menonaktifkan pelanggan',
            request()->ip(),
            function () use ($customer) {
                $customer->update(['is_active' => false]);
            }
        );

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil dinonaktifkan.');
    }
}
