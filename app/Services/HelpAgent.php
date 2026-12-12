<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Models\HelpQuestion;
use App\Models\PlatformSetting as P;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * TDS Sahayak, the in-app helper.
 *  - guides(): the help guides this user can use (package modules and role)
 *  - search(): instant search in those guides (works without AI)
 *  - answer(): asks Claude with the guides as knowledge; without AI, over the daily limit or on an error, the best guide answers
 */
class HelpAgent
{
    public const MODELS = ['claude-opus-5-5' => 'Claude Opus 5.5 (best answers)', 'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (cheaper)', 'claude-haiku-5-5' => 'Claude Haiku 5.5 (cheapest)'];

    /** Per 1M tokens, USD (input, output) - only for the owner's cost estimate. */
    public const PRICES = ['claude-opus-5-5' => [4, 20], 'claude-sonnet-5-5' => [2, 10], 'claude-haiku-5-5' => [0.10, 0.50]];

    public static function all(): array
    {
        return require resource_path('data/help.php');
    }

    /** Guides this user can follow: their role, and modules in the school's package. */
    public static function guides(?User $user, ?School $school): array
    {
        return array_values(array_filter(self::all(), fn ($g) => (! $g['roles'] || ($user && in_array($user->role, $g['roles'], true)))
            && (! $g['feature'] || ! $school || $school->hasFeature($g['feature']))));
    }

    /** A guide as the widget shows it. */
    public static function present(array $g): array
    {
        return ['id' => $g['id'], 'title' => $g['title'], 'steps' => $g['steps'], 'words' => $g['words'],
            'url' => $g['route'] && Route::has($g['route']) ? route($g['route']) : null];
    }

    /** Best guides for a question (word overlap, title words count double). */
    public static function search(string $q, array $guides, int $limit = 3): array
    {
        $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($q)), fn ($w) => mb_strlen($w) > 1 && ! in_array($w, ['kaise', 'karu', 'kare', 'karein', 'how', 'the', 'to', 'kya', 'hai', 'me', 'mein', 'ka', 'ki', 'ke', 'do', 'and', 'kar', 'ho', 'se', 'is'], true));
        if (! $words) {
            return [];
        }
        $words = array_map(fn ($w) => mb_strlen($w) > 3 && str_ends_with($w, 's') ? mb_substr($w, 0, -1) : $w, $words); // fees → fee
        $scored = [];
        foreach ($guides as $g) {
            $title = mb_strtolower($g['title']);
            $hay = mb_strtolower($g['words'].' '.implode(' ', $g['steps']));
            $score = 0;
            foreach ($words as $w) {
                $score += (str_contains($title, $w) ? 3 : 0) + (str_contains($hay, $w) ? 1 : 0);
            }
            if ($score > 0) {
                $scored[] = [$score, $g];
            }
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);

        return array_map(fn ($x) => $x[1], array_slice($scored, 0, $limit));
    }

    public static function ready(): bool
    {
        return P::get('help_ai_enabled') === '1' && P::get('anthropic_api_key');
    }

    public static function model(): string
    {
        $m = (string) P::get('help_model');

        return isset(self::MODELS[$m]) ? $m : 'claude-opus-5-5';
    }

    public static function usedToday(?School $school): int
    {
        return HelpQuestion::where('school_id', $school?->id)->where('source', 'ai')->where('created_at', '>=', today())->count();
    }

    public static function limitReached(?School $school): bool
    {
        return self::usedToday($school) >= max(0, (int) P::get('help_daily_limit'));
    }

    /**
     * @param  array<int, array{role: string, text: string}>  $history  earlier turns of this chat (from the browser)
     * @return array{answer: string, guides: array, source: string, id: int}
     */
    public function answer(User $user, ?School $school, string $question, array $history = [], ?string $page = null): array
    {
        $guides = self::guides($user, $school);
        $matches = self::search($question, $guides);
        $source = 'guide';
        $text = null;
        $in = $out = 0;

        if (self::ready() && ! self::limitReached($school)) {
            try {
                [$text, $in, $out] = $this->ask($this->system(), $this->messages($user, $school, $question, $history, $page));
                $source = 'ai';
                // the guide ids the model points to become the buttons
                if (preg_match('/^\s*GUIDES:\s*(.*)$/mi', $text, $m)) {
                    $ids = array_filter(array_map('trim', explode(',', $m[1])));
                    $byId = collect($guides)->keyBy('id');
                    $picked = array_values(array_filter(array_map(fn ($id) => $byId[$id] ?? null, $ids)));
                    $matches = $picked ?: $matches;
                    $text = trim(preg_replace('/^\s*GUIDES:.*$/mi', '', $text));
                }
            } catch (\Throwable $e) {
                report($e);
                $text = null;
            }
        }

        if ($text === null || $text === '') {
            $source = 'guide';
            $text = $matches
                ? "Yeh steps follow kariye:\n".implode("\n", array_map(fn ($s, $i) => ($i + 1).'. '.$s, $matches[0]['steps'], array_keys($matches[0]['steps'])))
                : 'Is sawaal ki guide nahi mili. Sawaal thoda badal kar poochiye (jaise "fee kaise jama karein"), ya humein WhatsApp kariye: +'.preg_replace('/\D/', '', (string) P::get('contact_whatsapp')).'.';
        }

        $log = HelpQuestion::create(['school_id' => $school?->id, 'user_id' => $user->id, 'question' => mb_substr($question, 0, 2000), 'answer' => mb_substr($text, 0, 4000),
            'source' => $source, 'page' => $page ? mb_substr($page, 0, 80) : null, 'input_tokens' => $in, 'output_tokens' => $out]);

        return ['answer' => $text, 'guides' => array_map([self::class, 'present'], array_slice($matches, 0, 3)), 'source' => $source, 'id' => $log->id];
    }

    /** The fixed part of the prompt: rules + every guide (same for all schools, so it is cached). */
    public function system(): array
    {
        $kb = collect(self::all())->map(fn ($g) => '['.$g['id'].'] '.$g['title'].($g['feature'] ? ' (needs the '.$g['feature'].' module)' : '').($g['roles'] ? ' — roles: '.implode(', ', $g['roles']) : '')
            ."\n".implode("\n", array_map(fn ($s, $i) => '  '.($i + 1).'. '.$s, $g['steps'], array_keys($g['steps']))))->implode("\n\n");

        $rules = <<<'TXT'
You are "TDS Sahayak", the helper inside TDS School Management Software, used by school staff in India (admin, principal, accounts, reception, teachers, transport manager). Help them use the software.

How to answer:
- Reply in the language and script the user writes in: Hinglish in Latin letters if they write Hinglish, Hindi in Devanagari if they write Hindi, English if English. Keep menu and button names in English exactly as in the guides (e.g. "Collect Fee", "Save").
- Be short and practical: numbered steps, at most about 120 words. No greetings or filler.
- Use only what the guides below say about the software. If something is not covered, say you are not sure and suggest WhatsApp support. Never invent menus, buttons or features.
- If the context says the school's package does not include a module, say it is locked in their package and can be unlocked from Plan & Billing.
- If the user's role cannot do it, say who in the school can (e.g. the admin).
- Only help with using this software. Politely decline other topics. Never ask for or repeat passwords, API keys or bank details.
- On the last line write GUIDES: followed by up to 3 ids of the most relevant guides from the list, comma separated (for example "GUIDES: collect-fee, pending-fees"), or "GUIDES:" with nothing if none fits.

Guides:
TXT;

        return [['type' => 'text', 'text' => $rules."\n\n".$kb, 'cacheControl' => ['type' => 'ephemeral']]];
    }

    /** Earlier turns + this question, with who is asking and from where. */
    public function messages(User $user, ?School $school, string $question, array $history, ?string $page): array
    {
        $msgs = [];
        foreach (array_slice($history, -6) as $h) {
            $role = ($h['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $t = trim(mb_substr((string) ($h['text'] ?? ''), 0, 1000));
            if ($t === '' || ($msgs === [] && $role === 'assistant')) {
                continue;
            }
            if ($msgs && end($msgs)['role'] === $role) {
                $msgs[count($msgs) - 1]['content'] .= "\n".$t;

                continue;
            }
            $msgs[] = ['role' => $role, 'content' => $t];
        }
        $locked = $school ? collect(\App\Models\Plan::FEATURES)->keys()->reject(fn ($f) => $school->hasFeature($f))->implode(', ') : '';
        $context = 'Context: role '.$user->role.'; package '.($school?->planLabel() ?? '—').($locked ? '; locked modules: '.$locked : '').($page ? '; current page: '.$page : '').'.';
        $q = $context."\n\nQuestion: ".mb_substr($question, 0, 1000);
        if ($msgs && end($msgs)['role'] === 'user') {
            $msgs[count($msgs) - 1]['content'] .= "\n\n".$q;
        } else {
            $msgs[] = ['role' => 'user', 'content' => $q];
        }

        return $msgs;
    }

    /** One call to Claude. Returns [text, input tokens, output tokens]. Throws on API errors. */
    protected function ask(array $system, array $messages): array
    {
        $model = self::model();
        $client = new Client(apiKey: (string) P::get('anthropic_api_key'));
        $args = [
            'maxTokens' => 1500,
            'messages' => $messages,
            'model' => $model,
            'system' => $system,
            'outputConfig' => ['effort' => 'low'],
            'requestOptions' => ['timeout' => 40, 'maxRetries' => 1],
        ];
        if ($model !== 'claude-haiku-5-5') {
            // if a safety check declines on this model, the API retries on a fallback model in the same call
            $args['betas'] = ['server-side-fallback-2026-07-01'];
            $args['fallbacks'] = 'default';
        }
        $msg = $client->beta->messages->create(...$args);

        if ($msg->stopReason === 'refusal') {
            return ['', (int) $msg->usage->inputTokens, (int) $msg->usage->outputTokens];
        }
        $text = '';
        foreach ($msg->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return [trim($text), (int) $msg->usage->inputTokens + (int) ($msg->usage->cacheReadInputTokens ?? 0) + (int) ($msg->usage->cacheCreationInputTokens ?? 0), (int) $msg->usage->outputTokens];
    }

    /** Owner's check that the key works. */
    public function test(): array
    {
        try {
            [$text] = $this->ask($this->system(), [['role' => 'user', 'content' => "Context: role admin.\n\nQuestion: fee kaise jama karein?"]]);

            return ['ok' => $text !== '', 'text' => $text];
        } catch (APIStatusException $e) {
            return ['ok' => false, 'text' => 'Claude API error '.$e->getCode().': '.$e->getMessage()];
        } catch (APIConnectionException $e) {
            return ['ok' => false, 'text' => 'Could not reach the Claude API: '.$e->getMessage()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'text' => $e->getMessage()];
        }
    }
}
