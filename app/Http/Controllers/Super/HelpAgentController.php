<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\HelpQuestion;
use App\Models\PlatformSetting;
use App\Services\HelpAgent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owner panel → Help agent: Claude API key, model, daily limit per school, and what schools ask. */
class HelpAgentController extends Controller
{
    public function index(Request $request)
    {
        $month = HelpQuestion::where('created_at', '>=', now()->startOfMonth());
        $tokens = (clone $month)->where('source', 'ai')->selectRaw('SUM(input_tokens) as i, SUM(output_tokens) as o')->first();
        [$pi, $po] = HelpAgent::PRICES[HelpAgent::model()];

        return view('super.help-agent', [
            'ready' => HelpAgent::ready(),
            'hasKey' => (bool) PlatformSetting::get('anthropic_api_key'),
            'enabled' => PlatformSetting::get('help_ai_enabled') === '1',
            'model' => HelpAgent::model(),
            'limit' => (int) PlatformSetting::get('help_daily_limit'),
            'stats' => [
                'today' => HelpQuestion::where('created_at', '>=', today())->count(),
                'month' => (clone $month)->count(),
                'ai' => (clone $month)->where('source', 'ai')->count(),
                'helpful' => (clone $month)->where('helpful', true)->count(),
                'unhelpful' => (clone $month)->where('helpful', false)->count(),
                'cost' => round(((int) ($tokens->i ?? 0) * $pi + (int) ($tokens->o ?? 0) * $po) / 1000000, 2),
            ],
            'questions' => HelpQuestion::with(['school', 'user'])
                ->when($request->filter === 'unhelpful', fn ($q) => $q->where('helpful', false))
                ->when($request->filter === 'guide', fn ($q) => $q->where('source', 'guide'))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'anthropic_api_key' => ['nullable', 'string', 'max:300'],
            'help_model' => ['required', Rule::in(array_keys(HelpAgent::MODELS))],
            'help_daily_limit' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);
        $enable = $request->boolean('help_ai_enabled');
        if ($enable && ! ($data['anthropic_api_key'] ?? null) && ! PlatformSetting::get('anthropic_api_key')) {
            return back()->withErrors(['anthropic_api_key' => 'Enter the Claude API key to switch AI answers on.']);
        }
        if ($data['anthropic_api_key'] ?? null) {
            PlatformSetting::put('anthropic_api_key', trim($data['anthropic_api_key'])); // blank = keep the saved key
        }
        PlatformSetting::put('help_model', $data['help_model']);
        PlatformSetting::put('help_daily_limit', (string) $data['help_daily_limit']);
        PlatformSetting::put('help_ai_enabled', $enable ? '1' : '0');

        return back()->with('success', 'Help agent saved.');
    }

    public function test(HelpAgent $agent)
    {
        if (! PlatformSetting::get('anthropic_api_key')) {
            return back()->with('error', 'Save the Claude API key first.');
        }
        $r = $agent->test();

        return back()->with($r['ok'] ? 'success' : 'error', $r['ok'] ? 'The key works. Sample answer: '.mb_substr($r['text'], 0, 400) : $r['text']);
    }
}
