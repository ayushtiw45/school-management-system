<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $plans = \App\Models\Plan::ordered()->where('is_active', true)->get();

        return view('home', [
            'trialDays' => (int) PlatformSetting::get('trial_days'),
            'plans' => $plans,
            'fromPrice' => number_format((float) ($plans->min('price_monthly') ?? 0)),
            'gstRate' => \App\Services\Plans::gstRate(),
        ]);
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(isset(SetLocale::LOCALES[$locale]), 404);
        $request->session()->put('locale', $locale);

        return back()->withCookie(cookie()->forever('locale', $locale));
    }
}
