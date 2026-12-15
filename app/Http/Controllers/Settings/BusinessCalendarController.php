<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessCalendarController extends Controller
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
        $calendar = DB::table('business_calendar')
            ->where('branch_id', $branchId)
            ->orderBy('date')
            ->get();

        return view('settings.calendar', compact('calendar', 'branchId'));
    }

    public function update(Request $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'workshop_setting.update'), 403);

        $branchId = auth()->user()->branch_id;
        $date = $request->input('date');
        $isClosed = $request->boolean('is_closed');
        $openTime = $request->input('open_time');
        $closeTime = $request->input('close_time');
        $note = $request->input('note');

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah kalender bisnis',
            $request->ip(),
            function () use ($branchId, $date, $isClosed, $openTime, $closeTime, $note) {
                DB::table('business_calendar')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'date' => $date,
                    'is_closed' => $isClosed,
                    'open_time' => $openTime,
                    'close_time' => $closeTime,
                    'note' => $note,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Kalender bisnis berhasil disimpan.');
    }
}
