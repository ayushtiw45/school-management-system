<?php

namespace Tests\Feature;

use App\Http\Controllers\SitemapController;
use App\Support\Tenant;

/** Technical SEO of the public website (titles, canonical, robots, schema, sitemap). */
class WebsiteSeoTest extends SchoolTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        auth()->logout();
        Tenant::set(null);
    }

    public function test_home_page_has_keyword_title_meta_and_schema(): void
    {
        $html = $this->get('/?from=ad')->assertOk()->getContent();
        $this->assertStringContainsString('<title>School Management Software &amp; School ERP in India | TDS School</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/">', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
        $this->assertStringContainsString('property="og:title"', $html);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            $this->assertNotNull($data, 'every JSON-LD block is valid JSON');
            $this->assertSame(['@context', '@graph'], array_keys($data), 'schema.org context key is intact');
            $this->assertSame('https://schema.org', $data['@context']);
            foreach ($data['@graph'] as $node) {
                $types[] = $node['@type'];
            }
        }
        $this->assertEqualsCanonicalizing(['Organization', 'WebSite', 'SoftwareApplication', 'FAQPage'], $types);
    }

    public function test_login_and_thank_you_pages_are_noindex(): void
    {
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('password.request'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('demo.thanks'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/demo')->assertSee('<meta name="robots" content="index, follow', false);
    }

    public function test_every_public_page_has_its_own_title_and_description(): void
    {
        $seen = [];
        foreach (array_keys(SitemapController::PAGES) as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#', $html, $t);
            $this->assertNotEmpty($t[1] ?? '', $name);
            $this->assertNotContains($t[1], $seen, "duplicate title on {$name}");
            $seen[] = $t[1];
            $this->assertMatchesRegularExpression('#<meta name="description" content=".{50,}">#', $html, $name);
        }
    }

    public function test_sitemap_lists_only_public_pages_and_robots_points_to_it(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc);
        $this->assertCount(count(SitemapController::PAGES) + 1 + count(\App\Http\Controllers\FeaturePageController::pages()), $doc->url);
        $this->assertStringContainsString('<loc>'.url('/demo').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/').'/</loc>', $xml);
        $this->assertStringNotContainsString('login', $xml);
        $this->assertStringContainsString('Sitemap: https://schoolapp.thedigitalstrokes.in/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }
}
