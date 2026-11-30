<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** School → Activity Log: who added, changed or deleted fees, receipts, students, expenses, logins and salaries. */
class ActivityController extends Controller
{
    public static function filtered(Request $request, ?int $schoolId)
    {
        return AuditLog::with(['user', 'school'])
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->subject, fn ($q, $s) => $q->where('subject_type', $s))
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->when($request->date('from'), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($request->date('to'), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()))
            ->when($request->q, fn ($q, $t) => $q->where('label', 'like', '%'.$t.'%'))
            ->latest('id')->paginate(50)->withQueryString();
    }

    public function index(Request $request)
    {
        return view('activity.index', [
            'logs' => self::filtered($request, Tenant::id()),
            'users' => User::where('school_id', Tenant::id())->orderBy('name')->get(['id', 'name']),
            'deletedToday' => AuditLog::where('school_id', Tenant::id())->where('action', 'deleted')->where('created_at', '>=', today())->count(),
        ]);
    }
}
