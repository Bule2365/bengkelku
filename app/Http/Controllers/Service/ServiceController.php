<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ServiceRequest;
use App\Modules\Settings\Models\Service;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.view'), 403);

        $services = Service::where('branch_id', auth()->user()->branch_id)
            ->orderBy('code')
            ->get();

        return view('services.index', compact('services'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.create'), 403);

        return view('services.create');
    }

    public function store(ServiceRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.create'), 403);

        DbContext::transaction(
            auth()->user()->id,
            'Membuat layanan katalog baru',
            request()->ip(),
            function () use ($request) {
                Service::create([
                    'branch_id' => auth()->user()->branch_id,
                    'code' => $request->input('code'),
                    'name' => $request->input('name'),
                    'description' => $request->input('description'),
                    'default_duration_min' => $request->input('default_duration_min'),
                    'default_price' => $request->input('default_price'),
                    'is_active' => $request->boolean('is_active'),
                ]);
            }
        );

        return redirect()->route('services.index')->with('success', 'Layanan berhasil dibuat.');
    }

    public function edit(Service $service)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.update'), 403);

        if ($service->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        return view('services.edit', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.update'), 403);

        if ($service->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $restriction = $this->authorizer->restriction($user, 'service_catalog.update');
        $priceChangeNeedsApproval = $restriction === 'price_change_needs_owner';

        $newPrice = $request->input('default_price');
        $priceChanged = $newPrice !== null && (int) $newPrice !== (int) $service->default_price;

        // Perubahan harga oleh non-Owner butuh persetujuan Owner (price_change_needs_owner)
        if ($priceChanged && $priceChangeNeedsApproval) {
            DbContext::transaction(
                $user->id,
                'Mengajukan persetujuan perubahan harga layanan',
                request()->ip(),
                function () use ($service, $request, $user) {
                    DB::table('approval_requests')->insert([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $service->branch_id,
                        'request_type' => 'price_change',
                        'entity_type' => 'service',
                        'entity_id' => $service->id,
                        'payload' => json_encode(['default_price' => $request->input('default_price')]),
                        'reason' => $request->input('reason', 'Perubahan harga layanan katalog'),
                        'status' => 'pending',
                        'requested_by' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            );

            return back()->with('info', 'Perubahan harga layanan perlu persetujuan Owner sebelum berlaku.');
        }

        DbContext::transaction(
            $user->id,
            'Mengubah data layanan katalog',
            request()->ip(),
            function () use ($service, $request) {
                $service->update([
                    'code' => $request->input('code'),
                    'name' => $request->input('name'),
                    'description' => $request->input('description'),
                    'default_duration_min' => $request->input('default_duration_min'),
                    'default_price' => $request->input('default_price', $service->default_price),
                    'is_active' => $request->boolean('is_active'),
                ]);
            }
        );

        return redirect()->route('services.index')->with('success', 'Layanan berhasil diubah.');
    }

    public function deactivate(Request $request, Service $service)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.delete'), 403);

        if ($service->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        DbContext::transaction(
            auth()->user()->id,
            'Menonaktifkan layanan katalog',
            request()->ip(),
            function () use ($service) {
                $service->update(['is_active' => false]);
            }
        );

        return redirect()->route('services.index')->with('success', 'Layanan berhasil dinonaktifkan.');
    }
}
