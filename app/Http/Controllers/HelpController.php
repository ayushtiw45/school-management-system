<?php

namespace App\Http\Controllers;

use App\Models\HelpQuestion;
use App\Services\HelpAgent;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** The helper bubble on every school page. */
class HelpController extends Controller
{
    public function ask(Request $request, HelpAgent $agent)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:1000'],
            'page' => ['nullable', 'string', 'max:80'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['nullable', 'string'],
            'history.*.text' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json($agent->answer($request->user(), Tenant::school(), $data['q'], $data['history'] ?? [], $data['page'] ?? null));
    }

    public function feedback(Request $request, HelpQuestion $question)
    {
        abort_unless($question->user_id === $request->user()->id, 404);
        $question->update(['helpful' => $request->boolean('helpful')]);

        return response()->json(['ok' => true]);
    }
}
