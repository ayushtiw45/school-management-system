<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Class-wise fee structure: a grid of class × fee category amounts for one session. */
class FeeStructureController extends Controller
{
    public function index(Request $request)
    {
        $sessions = AcademicSession::orderByDesc('start_date')->get();
        $session = $sessions->firstWhere('id', $request->session_id) ?? AcademicSession::current();
        if (! $session) {
            return redirect()->route('sessions.index')->with('error', 'Please create an academic session first.');
        }

        $grid = FeeStructure::where('academic_session_id', $session->id)->get()
            ->groupBy('school_class_id')
            ->map(fn ($rows) => $rows->pluck('amount', 'fee_head_id'));

        return view('fees.structure', [
            'sessions' => $sessions,
            'session' => $session,
            'classes' => SchoolClass::ordered()->get(),
            'heads' => FeeHead::orderBy('name')->get(),
            'grid' => $grid,
        ]);
    }

    /**
     * Saves only the amounts that were changed on this page. The page sends the amounts it showed ("orig"):
     * an amount someone else changed in the meantime is not overwritten, and the user is told which ones.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['required', \App\Support\Tenant::exists('academic_sessions')],
            'amounts' => ['array'],
            'amounts.*' => ['array'],
            'amounts.*.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'orig' => ['nullable', 'array'],
            'orig.*' => ['array'],
            'orig.*.*' => ['nullable', 'numeric'],
        ]);
        $norm = fn ($v) => $v === null || $v === '' || (float) $v == 0 ? null : round((float) $v, 2);
        $classes = SchoolClass::pluck('name', 'id');
        $heads = FeeHead::pluck('name', 'id');
        $orig = $request->has('orig') ? (array) $request->input('orig', []) : null;
        $saved = 0;
        $conflicts = [];

        DB::transaction(function () use ($data, $orig, $norm, $classes, $heads, &$saved, &$conflicts) {
            $current = FeeStructure::where('academic_session_id', $data['session_id'])->lockForUpdate()->get()
                ->keyBy(fn ($r) => $r->school_class_id.'-'.$r->fee_head_id);
            foreach ($data['amounts'] ?? [] as $classId => $row) {
                foreach ($row as $headId => $amount) {
                    if (! isset($classes[$classId], $heads[$headId])) {
                        continue; // not a class / fee category of this school
                    }
                    $new = $norm($amount);
                    $db = $norm($current[$classId.'-'.$headId]->amount ?? null);
                    if ($orig !== null) {
                        $shown = $norm($orig[$classId][$headId] ?? null);
                        if ($new === $shown) {
                            continue; // not changed on this page: leave it as it is now
                        }
                        if ($db !== $shown && $db !== $new) {
                            $conflicts[] = $classes[$classId].' · '.$heads[$headId];

                            continue; // someone else changed it after this page was opened
                        }
                    }
                    if ($new === $db) {
                        continue;
                    }
                    $key = ['academic_session_id' => $data['session_id'], 'school_class_id' => $classId, 'fee_head_id' => $headId];
                    $new === null ? FeeStructure::where($key)->delete() : FeeStructure::updateOrCreate($key, ['amount' => $new]);
                    $saved++;
                }
            }
        });

        $res = back()->with('success', $saved ? "Fee structure saved: {$saved} amount(s) changed." : 'Nothing was changed.');

        return $conflicts
            ? $res->with('error', 'Not saved because someone else changed them after you opened this page: '.implode(', ', array_slice($conflicts, 0, 8)).(count($conflicts) > 8 ? ' …' : '').'. The page now shows the latest amounts; change them again if needed.')
            : $res;
    }

    public function generate(Request $request, FeeService $fees)
    {
        $data = $request->validate([
            'session_id' => ['required', \App\Support\Tenant::exists('academic_sessions')],
            'class_id' => ['nullable', \App\Support\Tenant::exists('school_classes')],
        ]);
        $session = AcademicSession::findOrFail($data['session_id']);

        $created = 0;
        Student::where('academic_session_id', $session->id)
            ->where('status', 'active')
            ->when($data['class_id'] ?? null, fn ($q, $id) => $q->where('school_class_id', $id))
            ->each(function (Student $s) use ($fees, $session, &$created) {
                $created += $fees->generateForStudent($s, $session);
            });

        return back()->with('success', "{$created} new fee due(s) assigned to students.");
    }
}
