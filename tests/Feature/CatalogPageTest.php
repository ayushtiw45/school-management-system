<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Support\Tenant;

class CatalogPageTest extends SchoolTestCase
{
    public function test_catalog_page_exists_and_is_in_the_menu(): void
    {
        Tenant::set(null);
        $this->get(route('catalog'))->assertOk()->assertSee('Smarter School Management');
        $this->get('/')->assertSee(route('catalog'));
    }

    public function test_catalog_shows_all_ten_pages_and_thirteen_modules(): void
    {
        Tenant::set(null);
        $cat = require resource_path('data/catalog.php');
        $res = $this->get(route('catalog'))->assertOk();

        foreach (array_keys($cat['pages']) as $n) {
            $res->assertSee('id="page-'.$n.'"', false);
        }
        for ($m = 1; $m <= 13; $m++) {
            $res->assertSee('Module '.str_pad((string) $m, 2, '0', STR_PAD_LEFT));
        }
        $res->assertSee('Third-party SMS and automated WhatsApp API charges may apply.');
        $res->assertSee('BOOK YOUR FREE DEMO TODAY');
    }

    public function test_every_screenshot_used_by_the_catalog_exists(): void
    {
        $cat = require resource_path('data/catalog.php');
        $screens = array_unique(array_merge(array_column($cat['steps'], 'screen'), ['dashboard', 'collect', 'transport', 'staff']));
        foreach (array_diff($screens, ['modules', 'mosaic', 'company']) as $key) {
            $this->assertFileExists(public_path('assets/catalog/'.$key.'.webp'), "Missing screenshot for {$key}");
        }
    }

    public function test_contact_details_come_from_owner_settings(): void
    {
        Tenant::set(null);
        $this->get(route('catalog'))->assertDontSee('[Official Contact Number]')->assertDontSee('[Official Email Address]');

        PlatformSetting::put('contact_phone', '+91 90000 11111');
        PlatformSetting::put('contact_email', 'hello@example.in');
        $this->get(route('catalog'))->assertSee('+91 90000 11111')->assertSee('hello@example.in');
    }
}
