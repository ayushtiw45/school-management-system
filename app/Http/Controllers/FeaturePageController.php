<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformSetting;

/** Website keyword pages (resources/data/features.php) and the pricing page. Website only. */
class FeaturePageController extends Controller
{
    public static function pages(): array
    {
        static $pages;

        return $pages ??= require resource_path('data/features.php');
    }

    public function show(string $slug)
    {
        $page = self::pages()[$slug] ?? abort(404);
        $plans = Plan::ordered()->where('is_active', true)->get();
        $price = number_format((float) ($plans->min('price_monthly') ?? 0));
        array_walk_recursive($page, function (&$v) use ($price) {
            if (is_string($v)) {
                $v = str_replace('{price}', $price, $v);
            }
        });

        return view('site.feature', ['slug' => $slug, 'page' => $page, 'pages' => self::pages(), 'trialDays' => (int) PlatformSetting::get('trial_days')]);
    }

    public function pricing()
    {
        $plans = Plan::ordered()->where('is_active', true)->get();

        return view('site.pricing', [
            'plans' => $plans,
            'pages' => self::pages(),
            'trialDays' => (int) PlatformSetting::get('trial_days'),
            'gstRate' => \App\Services\Plans::gstRate(),
            'fromPrice' => number_format((float) ($plans->min('price_monthly') ?? 0)),
        ]);
    }
}
