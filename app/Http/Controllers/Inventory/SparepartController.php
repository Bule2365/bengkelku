<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\SparepartRequest;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Inventory\Models\SparepartCategory;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SparepartController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.view'), 403);

        $branchId = auth()->user()->branch_id;
        $spareparts = Sparepart::where('branch_id', $branchId)
            ->orderBy('sku')
            ->get();

        return view('inventory.index', compact('spareparts'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.create'), 403);

        $categories = SparepartCategory::where('branch_id', auth()->user()->branch_id)
            ->orderBy('name')
            ->get();

        return view('inventory.create', compact('categories'));
    }

    public function store(SparepartRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.create'), 403);

        $user = auth()->user();
        $branchId = $user->branch_id;

        DbContext::transaction(
            $user->id,
            'Membuat master sparepart baru',
            $request->ip(),
            function () use ($request, $branchId) {
                Sparepart::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'sku' => strtoupper(trim($request->input('sku'))),
                    'name' => trim($request->input('name')),
                    'category_id' => $request->input('category_id'),
                    'brand' => $request->input('brand'),
                    'spec' => $request->input('spec'),
                    'uom' => $request->input('uom'),
                    'cost_price' => (int) $request->input('cost_price'),
                    'sell_price' => (int) $request->input('sell_price'),
                    'location' => $request->input('location'),
                    'min_stock' => $request->input('min_stock'),
                    'is_active' => $request->boolean('is_active'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('inventory.index')->with('success', 'Sparepart berhasil dibuat.');
    }

    public function edit(Sparepart $sparepart)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.update'), 403);

        if ($sparepart->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $categories = SparepartCategory::where('branch_id', auth()->user()->branch_id)
            ->orderBy('name')
            ->get();

        return view('inventory.edit', compact('sparepart', 'categories'));
    }

    public function update(SparepartRequest $request, Sparepart $sparepart)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.update'), 403);

        if ($sparepart->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mengubah data sparepart',
            $request->ip(),
            function () use ($sparepart, $request) {
                $sparepart->update([
                    'sku' => strtoupper(trim($request->input('sku'))),
                    'name' => trim($request->input('name')),
                    'category_id' => $request->input('category_id'),
                    'brand' => $request->input('brand'),
                    'spec' => $request->input('spec'),
                    'uom' => $request->input('uom'),
                    'cost_price' => (int) $request->input('cost_price'),
                    'sell_price' => (int) $request->input('sell_price'),
                    'location' => $request->input('location'),
                    'min_stock' => $request->input('min_stock'),
                    'is_active' => $request->boolean('is_active'),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('inventory.index')->with('success', 'Sparepart berhasil diubah.');
    }

    public function deactivate(Request $request, Sparepart $sparepart)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.delete'), 403);

        if ($sparepart->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Menonaktifkan sparepart',
            $request->ip(),
            function () use ($sparepart) {
                $sparepart->update(['is_active' => false, 'updated_at' => now()]);
            }
        );

        return redirect()->route('inventory.index')->with('success', 'Sparepart berhasil dinonaktifkan.');
    }
}
