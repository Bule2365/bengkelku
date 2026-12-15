<?php

declare(strict_types=1);

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'audit_log.view'), 403);

        $branchId = auth()->user()->branch_id;
        $query = DB::table('audit_logs')
            ->join('users', 'audit_logs.user_id', '=', 'users.id', 'left outer');

        $logs = $query->orderBy('audit_logs.occurred_at', 'desc')
            ->select(
                'audit_logs.*',
                'users.username as user_name'
            )
            ->paginate(25);

        return view('audit.index', compact('logs'));
    }
}
