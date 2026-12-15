<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'workshop_setting.view'), 403);

        $branchId = auth()->user()->branch_id;
        $settings = DB::table('workshop_settings')
            ->where('branch_id', $branchId)
            ->orderBy('key')
            ->get();

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'workshop_setting.update'), 403);

        $branchId = auth()->user()->branch_id;
        $data = $request->input('settings', []);

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah pengaturan bengkel',
            $request->ip(),
            function () use ($branchId, $data) {
                foreach ($data as $key => $value) {
                    DB::table('workshop_settings')
                        ->where('branch_id', $branchId)
                        ->where('key', $key)
                        ->update(['value' => json_encode($value), 'updated_at' => now()]);
                }
            }
        );

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
