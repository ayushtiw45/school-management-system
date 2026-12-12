<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\SetupChecklist;
use Illuminate\Http\Request;

class SetupChecklistController extends Controller
{
    /** Hide or bring back the "Get your school ready" list on the dashboard. */
    public function toggle(Request $request)
    {
        $hide = $request->boolean('hide');
        Setting::put(SetupChecklist::HIDDEN_KEY, $hide ? '1' : '0');

        return redirect()->route('dashboard')->with('success', $hide
            ? 'Setup checklist hidden. You can bring it back from the dashboard at any time.'
            : 'Setup checklist is back on your dashboard.');
    }
}
