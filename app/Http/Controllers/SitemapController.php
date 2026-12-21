<?php

namespace App\Http\Controllers;

/** Website sitemap for Google (only the public website pages, never school data). */
class SitemapController extends Controller
{
    /** Public website pages: route name => [change frequency, priority]. */
    public const PAGES = [
        'home' => ['weekly', '1.0'],
        'demo-tour' => ['weekly', '0.9'],
        'register' => ['monthly', '0.8'],
        'demo' => ['monthly', '0.8'],
        'whats-new' => ['weekly', '0.6'],
        'contact' => ['monthly', '0.6'],
        'privacy' => ['yearly', '0.2'],
        'terms' => ['yearly', '0.2'],
        'refund' => ['yearly', '0.2'],
    ];

    public function __invoke()
    {
        $lastmod = date('Y-m-d', (int) @filemtime(resource_path('data/changelog.json')) ?: time());
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        $pages = self::PAGES;
        $pages['pricing'] = ['monthly', '0.9'];
        foreach (array_keys(FeaturePageController::pages()) as $slug) {
            $pages['page.'.$slug] = ['monthly', '0.9'];
        }
        foreach ($pages as $name => [$freq, $prio]) {
            $xml .= '  <url><loc>'.e($name === 'home' ? url('/').'/' : route($name)).'</loc><lastmod>'.$lastmod.'</lastmod><changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority></url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
