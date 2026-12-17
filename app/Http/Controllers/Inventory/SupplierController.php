<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Supplier;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupplierController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'supplier.view'), 403);

        $branchId = auth()->user()->branch_id;
        $suppliers = Supplier::where('branch_id', $branchId)
            ->orderBy('name')
            ->get();

        return view('inventory.supplier.index', compact('suppliers'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'supplier.create'), 403);

        return view('inventory.supplier.create');
    }

    public function store(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'supplier.create'), 403);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Membuat supplier baru',
            $request->ip(),
            function () use ($request, $user) {
                Supplier::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $user->branch_id,
                    'name' => $request->input('name'),
                    'contact_name' => $request->input('contact_name'),
                    'phone' => $request->input('phone'),
                    'address' => $request->input('address'),
                    'note' => $request->input('note'),
                    'is_active' => $request->boolean('is_active'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('inventory.supplier.index')->with('success', 'Supplier berhasil dibuat.');
    }

    public function deactivate(Request $request, Supplier $supplier)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'supplier.delete'), 403);

        if ($supplier->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Menonaktifkan supplier',
            $request->ip(),
            function () use ($supplier) {
                $supplier->update(['is_active' => false, 'updated_at' => now()]);
            }
        );

        return redirect()->route('inventory.supplier.index')->with('success', 'Supplier berhasil dinonaktifkan.');
    }
}
