<?php

namespace App\Http\Middleware;

use App\Models\Plan;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Module that depends on the school's package (e.g. feature:transport). */
class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $school = Tenant::school();
        if ($school && ! $school->hasFeature($feature)) {
            return self::locked($request, $feature);
        }

        return $next($request);
    }

    /** The "locked" answer: a page with what the module offers and an Upgrade button (JSON for scripts). */
    public static function locked(Request $request, string $feature): Response
    {
        $school = Tenant::school();
        $info = \App\Support\Upgrade::all($school)[$feature] ?? null;
        $msg = ($info['title'] ?? (Plan::FEATURES[$feature] ?? ucfirst($feature))).' is not in your '.($school?->plan?->name ?? '').' package.'
            .(! empty($info['plan']) ? " It comes with the {$info['plan']} package — upgrade on Plan & Billing." : '');
        if ($request->expectsJson()) {
            return response()->json(['message' => $msg], 403);
        }
        if (! $request->isMethodSafe() || ! $info) {
            return redirect()->route('billing')->with('error', $msg);
        }

        return response()->view('locked', ['info' => $info], 403);
    }
}
