<?php

namespace Tests\Feature;

use App\Support\Changelog;
use App\Support\Tenant;

class WhatsNewTest extends SchoolTestCase
{
    public function test_every_version_has_release_notes(): void
    {
        $version = trim(file_get_contents(base_path('VERSION')));
        $this->assertSame($version, Changelog::all()[0]['version'], 'Add an entry for '.$version.' at the top of resources/data/changelog.json');
        foreach (Changelog::all() as $r) {
            $this->assertNotEmpty($r['changes'], "v{$r['version']} has no changes");
            foreach ($r['changes'] as $c) {
                $this->assertArrayHasKey($c['type'], Changelog::TYPES);
                $this->assertContains($c['audience'] ?? 'school', ['school', 'owner']);
                $this->assertNotEmpty($c['en']);
                $this->assertNotEmpty($c['hi']);
            }
        }
    }

    public function test_public_page_home_banner_and_hindi(): void
    {
        Tenant::set(null);
        $latest = Changelog::latest();
        $releases = Changelog::releases();
        $this->get(route('whats-new'))->assertOk()->assertSee("What's new")->assertSee('v'.$latest['version'])
            ->assertSee($latest['changes'][0]['en'])->assertSee('v'.$releases[1]['version'])->assertSee('Previous update')
            ->assertDontSee('v'.$releases[2]['version'].'<', false);
        $this->get('/')->assertOk()->assertSee('v'.$latest['version'])->assertSee(route('whats-new'));
        $this->get('/lang/hi');
        $this->get(route('whats-new'))->assertOk()->assertSee('नया क्या है')->assertSee($latest['changes'][0]['hi']);
    }

    public function test_owner_panel_changes_never_show_publicly(): void
    {
        Tenant::set(null);
        $owner = collect(Changelog::all())->flatMap(fn ($r) => $r['changes'])->first(fn ($c) => ! Changelog::isPublic($c));
        $this->assertNotNull($owner);
        $this->get(route('whats-new'))->assertOk()->assertDontSee($owner['en'])->assertDontSee('Owner panel');
        $this->get('/')->assertDontSee('Owner-only');
        $this->assertTrue(collect(Changelog::releases())->flatMap(fn ($r) => $r['changes'])->every(fn ($c) => Changelog::isPublic($c)));
        // a release with only owner changes is skipped: the latest public one is shown instead
        $ownerOnly = collect(Changelog::all())->first(fn ($r) => collect($r['changes'])->every(fn ($c) => ! Changelog::isPublic($c)));
        $this->assertNotNull($ownerOnly);
        $this->assertNotContains($ownerOnly['version'], collect(Changelog::releases())->pluck('version'));

        $this->actingAs(\App\Models\User::where('email', 'owner@tds.test')->first())->get(route('super.update'))->assertOk()->assertSee($owner['en'])->assertSee('Owner');
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertOk();
    }
}
