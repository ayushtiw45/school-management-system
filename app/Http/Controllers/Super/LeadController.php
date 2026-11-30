<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owner panel → Leads: schools that asked for a demo, with status and follow-up date. */
class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->whereNotIn('status', ['won', 'lost']))
            ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%$t%")->orWhere('school_name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")->orWhere('city', 'like', "%$t%")))
            ->orderByRaw('CASE WHEN follow_up IS NULL THEN 1 ELSE 0 END')->orderBy('follow_up')->latest('id')
            ->paginate(40)->withQueryString();

        return view('super.leads', [
            'leads' => $leads,
            'counts' => Lead::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'due' => Lead::whereNotIn('status', ['won', 'lost'])->whereDate('follow_up', '<=', today())->count(),
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Lead::STATUSES))], 'follow_up' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $lead->update(['status' => $data['status'], 'follow_up' => $data['follow_up'] ?? null, 'notes' => $data['notes'] ?? null]);

        return back()->with('success', 'Lead saved.');
    }
}
