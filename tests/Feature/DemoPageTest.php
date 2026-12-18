<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\PlatformSetting;
use App\Support\Changelog;
use App\Support\Tenant;

/** The website's Demo page (v1.17.0): full-screen slides by role, all modules, latest updates. */
class DemoPageTest extends SchoolTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        auth()->logout();
        Tenant::set(null);
    }

    public function test_demo_page_is_in_the_menu_and_shows_role_demos(): void
    {
        $this->get('/demo')->assertOk()
            ->assertSee('See TDS School')
            ->assertSee('Who is watching?')
            ->assertSeeInOrder(['data-role="teacher"', 'data-role="office"', 'data-role="principal"', 'data-role=""'], false)
            ->assertSee('Start full demo')
            ->assertSee('id="dv"', false);
        $this->get('/')->assertSee(route('demo-tour'));
    }

    public function test_old_catalog_and_school_day_links_lead_to_the_demo_page(): void
    {
        $this->get('/catalog')->assertStatus(301)->assertRedirect('/demo');
        $this->get('/a-school-day')->assertStatus(301)->assertRedirect('/demo');
    }

    public function test_all_catalog_modules_and_new_modules_are_listed(): void
    {
        $cat = require resource_path('data/catalog.php');
        $titles = array_column(array_filter($cat['steps'], fn ($s) => ! empty($s['module'])), 'title');
        $this->assertCount(13, $titles);

        $res = $this->get('/demo')->assertOk();
        foreach (array_merge(array_map('e', $titles), ['Student Attendance', 'Exams &amp; Report Cards', 'Parent App &amp; Online Fees', 'Help, Safety &amp; Backups']) as $t) {
            $res->assertSee($t, false);
        }
        $res->assertSee('17 modules. One software.')
            ->assertSee('Third-party SMS and automated WhatsApp API charges may apply.')
            ->assertSee('Every login sees only its own work')
            ->assertSee("How your school's data stays safe", false)
            ->assertSee('Our Services');
    }

    public function test_latest_public_updates_are_shown_but_owner_only_changes_are_not(): void
    {
        $res = $this->get('/demo')->assertOk();
        $latest = Changelog::releases()[0];
        $res->assertSee('v'.$latest['version'])->assertSee($latest['title']['en'], false);
        foreach (Changelog::all() as $r) {
            foreach ($r['changes'] as $c) {
                if (! Changelog::isPublic($c) && strlen($c['en']) > 30) {
                    $res->assertDontSee(mb_substr($c['en'], 0, 60), false);
                }
            }
        }
    }

    public function test_every_slide_screenshot_and_thumbnail_exists(): void
    {
        $html = $this->get('/demo')->getContent();
        preg_match_all('#assets\\\\?/demo\\\\?/([a-z]+)\.webp#', $html, $m);
        $shots = array_unique($m[1]);
        $this->assertGreaterThanOrEqual(24, count($shots));
        foreach ($shots as $f) {
            $this->assertFileExists(public_path('assets/demo/'.$f.'.webp'));
            $this->assertFileExists(public_path('assets/demo/t/'.$f.'.webp'));
        }
    }

    public function test_contact_details_come_from_owner_settings(): void
    {
        PlatformSetting::put('contact_phone', '+91 90000 11111');
        $this->get('/demo')->assertSee('+91 90000 11111')->assertSee(route('demo', ['from' => 'demo-page']), false);
    }

    public function test_book_a_demo_form_moved_to_book_demo(): void
    {
        $this->assertSame(url('/book-demo'), route('demo'));
        $this->get(route('demo', ['from' => 'demo-page']))->assertOk()->assertSee('Book my free demo')->assertSee('value="demo-page"', false);
        $this->post(route('demo.store'), ['name' => 'Asha', 'school_name' => 'Asha School', 'phone' => '9839011113', 'source' => 'demo-page'])
            ->assertRedirect(route('demo.thanks'));
        $this->assertSame('demo-page', Lead::first()->source);
        $this->get('/demo/thanks')->assertRedirect('/book-demo/thanks');
        $this->get(route('demo.thanks'))->assertOk();
    }

    public function test_home_page_has_the_google_search_console_tag(): void
    {
        $this->get('/')->assertOk()->assertSee('<meta name="google-site-verification" content="Xn5wrQ7VybYEF0fkZU328RdNtjPHyCmejiWCexVs8p8">', false);
    }
}
