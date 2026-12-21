<?php

namespace Tests\Feature;

use App\Http\Controllers\FeaturePageController;
use App\Support\Tenant;

/** SEO landing pages for each module, plus the pricing page. */
class FeaturePagesTest extends SchoolTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        auth()->logout();
        Tenant::set(null);
    }

    private function schemaTypes(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            $this->assertNotNull($data, 'JSON-LD is valid');
            $this->assertSame('https://schema.org', $data['@context'] ?? null);
            foreach ($data['@graph'] ?? [$data] as $node) {
                $types[] = $node['@type'];
            }
        }

        return $types;
    }

    public function test_every_feature_page_loads_with_own_title_h1_and_schema(): void
    {
        $titles = [];
        foreach (FeaturePageController::pages() as $slug => $page) {
            $html = $this->get('/'.$slug)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#', $html, $t);
            $titles[] = $t[1];
            $this->assertSame(1, substr_count($html, '<h1'), $slug.' has one H1');
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'">', $html);
            $this->assertStringNotContainsString('{price}', $html);
            $types = $this->schemaTypes($html);
            $this->assertContains('FAQPage', $types);
            $this->assertContains('BreadcrumbList', $types);

            foreach ($page['shots'] as [$name]) {
                $this->assertFileExists(public_path('assets/demo/'.$name.'.webp'));
            }
            foreach ($page['related'] as $rel) {
                $this->assertTrue($rel === 'pricing' || isset(FeaturePageController::pages()[$rel]), $slug.' related '.$rel);
            }
        }
        $this->assertCount(count($titles), array_unique($titles));
    }

    public function test_pricing_page_shows_every_plan_and_links_modules(): void
    {
        $html = $this->get('/pricing')->assertOk()->getContent();
        foreach (\App\Models\Plan::ordered()->get() as $plan) {
            $this->assertStringContainsString(e($plan->name), $html);
            $this->assertStringContainsString('₹'.number_format((float) $plan->price_monthly), $html);
        }
        foreach (array_keys(FeaturePageController::pages()) as $slug) {
            $this->assertStringContainsString(url('/'.$slug), $html);
        }
        $this->assertContains('FAQPage', $this->schemaTypes($html));
    }

    public function test_home_links_to_feature_pages_and_sitemap_lists_them(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (array_keys(FeaturePageController::pages()) as $slug) {
            $this->assertStringContainsString(url('/'.$slug), $home);
            $this->assertStringContainsString('<loc>'.url('/'.$slug).'</loc>', $sitemap);
        }
        $this->assertStringContainsString('href="'.url('/pricing').'"', $home);
        $this->assertStringContainsString('<loc>'.url('/pricing').'</loc>', $sitemap);
    }
}
