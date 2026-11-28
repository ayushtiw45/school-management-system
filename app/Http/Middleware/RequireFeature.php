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
            $in = Plan::ordered()->where('is_active', true)->get()->first(fn ($p) => $p->has($feature));
            $msg = (Plan::FEATURES[$feature] ?? ucfirst($feature)).' is not in your '.($school->plan?->name ?? '').' package.'
                .($in ? " It comes with the {$in->name} package — upgrade on Plan & Billing." : '');
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 403);
            }

            return redirect()->route('billing')->with('error', $msg);
        }

        return $next($request);
    }
}
