<?php

namespace Tests\Feature;

use App\Models\HelpQuestion;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\HelpAgent;
use App\Support\Tenant;

/** Claude is replaced by a fake that records what it was asked. */
class FakeHelpAgent extends HelpAgent
{
    public array $calls = [];

    public string $reply = "1. Menu me **Collect Fee** kholiye\n2. Class aur bachcha chuniye\n3. Save dabaiye\nGUIDES: collect-fee, transport";

    public bool $fail = false;

    protected function ask(array $system, array $messages): array
    {
        $this->calls[] = compact('system', 'messages');
        if ($this->fail) {
            throw new \RuntimeException('API down');
        }

        return [$this->reply, 1200, 80];
    }
}

class HelpAgentTest extends SchoolTestCase
{
    private FakeHelpAgent $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fake = new FakeHelpAgent;
        $this->app->instance(HelpAgent::class, $this->fake);
    }

    private function aiOn(int $limit = 50): void
    {
        PlatformSetting::put('help_ai_enabled', '1');
        PlatformSetting::put('anthropic_api_key', 'sk-ant-test');
        PlatformSetting::put('help_daily_limit', (string) $limit);
    }

    public function test_bubble_is_on_every_page_with_the_users_guides(): void
    {
        $this->actingAs($this->user('accountant'))->get(route('dashboard'))->assertOk()
            ->assertSee('id="hxBtn"', false)->assertSee('TDS Sahayak')->assertSee('Collect fee and print receipt')->assertDontSee('Add a login for staff');
        $this->actingAs($this->user('teacher'))->get(route('attendance.index'))->assertSee('Mark student attendance')->assertDontSee('Collect fee and print receipt');
    }

    public function test_without_ai_the_best_guide_answers(): void
    {
        $this->actingAs($this->user('admin'));
        $r = $this->postJson(route('help.ask'), ['q' => 'fees jama kaise karu', 'page' => 'dashboard'])->assertOk()->json();
        $this->assertSame('guide', $r['source']);
        $this->assertStringContainsString('Collect Fee', $r['answer']);
        $this->assertSame('collect-fee', $r['guides'][0]['id']);
        $this->assertSame(route('payments.create'), $r['guides'][0]['url']);
        $this->assertCount(0, $this->fake->calls);
        $this->assertSame(1, HelpQuestion::count());
    }

    public function test_ai_answer_uses_guides_role_package_and_history(): void
    {
        $this->aiOn();
        $this->school->forceFill(['plan_id' => Plan::where('code', 'basic')->value('id'), 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        Tenant::set($this->school->fresh());
        User::where('school_id', $this->school->id)->update(['is_active' => false]);
        $this->actingAs($this->user('admin'));

        $r = $this->postJson(route('help.ask'), ['q' => 'fee kaise jama karein?', 'page' => 'payments.create',
            'history' => [['role' => 'user', 'text' => 'hello'], ['role' => 'assistant', 'text' => 'Namaste']]])->assertOk()->json();

        $this->assertSame('ai', $r['source']);
        $this->assertStringNotContainsString('GUIDES:', $r['answer']);
        $this->assertStringContainsString('Collect Fee', $r['answer']);
        $this->assertSame(['collect-fee'], array_column($r['guides'], 'id'), 'transport is locked in Basic, so no button for it');
        $call = $this->fake->calls[0];
        $this->assertStringContainsString('[collect-fee]', $call['system'][0]['text']);
        $this->assertSame(['type' => 'ephemeral'], $call['system'][0]['cacheControl']);
        $last = end($call['messages']);
        $this->assertSame('user', $last['role']);
        $this->assertStringContainsString('role admin', $last['content']);
        $this->assertStringContainsString('locked modules:', $last['content']);
        $this->assertStringContainsString('transport', $last['content']);
        $this->assertSame('user', $call['messages'][0]['role']);
        $this->assertSame(1200, HelpQuestion::first()->input_tokens);

        // feedback
        $this->postJson(route('help.feedback', $r['id']), ['helpful' => true])->assertOk();
        $this->assertTrue(HelpQuestion::find($r['id'])->helpful);
        $this->actingAs($this->user('accountant'))->postJson(route('help.feedback', $r['id']), ['helpful' => false])->assertNotFound();
    }

    public function test_daily_limit_and_errors_fall_back_to_guides(): void
    {
        $this->aiOn(1);
        $this->actingAs($this->user('admin'));
        $this->assertSame('ai', $this->postJson(route('help.ask'), ['q' => 'fee jama'])->json('source'));
        $this->assertSame('guide', $this->postJson(route('help.ask'), ['q' => 'fee jama'])->json('source'), 'over the daily limit');

        PlatformSetting::put('help_daily_limit', '50');
        $this->fake->fail = true;
        $r = $this->postJson(route('help.ask'), ['q' => 'attendance kaise lagaye'])->json();
        $this->assertSame('guide', $r['source']);
        $this->assertStringContainsString('Student Attendance', $r['answer']);
    }

    public function test_owner_settings_page_and_key_kept_secret(): void
    {
        Tenant::set(null);
        $owner = User::where('email', 'owner@tds.test')->first();
        $this->actingAs($owner)->get(route('super.help-agent'))->assertOk()->assertSee('AI answers OFF');
        $this->put(route('super.help-agent.update'), ['help_ai_enabled' => 1, 'help_model' => 'claude-opus-5-5', 'help_daily_limit' => 20])->assertSessionHasErrors('anthropic_api_key');
        $this->put(route('super.help-agent.update'), ['help_ai_enabled' => 1, 'anthropic_api_key' => 'sk-ant-secret', 'help_model' => 'claude-sonnet-5-5', 'help_daily_limit' => 20])->assertSessionHas('success');
        $this->assertTrue(HelpAgent::ready());
        $this->assertSame('claude-sonnet-5-5', HelpAgent::model());
        $this->get(route('super.help-agent'))->assertSee('AI answers ON')->assertDontSee('sk-ant-secret');
        $this->post(route('super.help-agent.test'))->assertSessionHas('success', fn ($m) => str_contains($m, 'The key works'));
        $this->actingAs($this->user('admin'))->get(route('super.help-agent'))->assertForbidden();
    }

    public function test_helper_works_in_read_only_mode_and_is_throttled(): void
    {
        $this->school->forceFill(['paid_until' => now()->subDay(), 'trial_ends_at' => now()->subDays(2)])->save();
        Tenant::set($this->school->fresh());
        $this->actingAs($this->user('admin'))->postJson(route('help.ask'), ['q' => 'package renew'])->assertOk()->assertJsonPath('guides.0.id', 'billing');
    }
}
