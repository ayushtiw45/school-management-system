<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * School software access:
 *  locked  (₹1 trial not paid yet) → every screen locked, only Billing opens
 *  active  → everything works
 *  expired → read-only: viewing, printing and reports work, nothing can be changed
 *  blocked → logged out
 */
class EnsureSchoolAccess
{
    private const ALWAYS = ['billing', 'billing.*', 'logout', 'password.edit', 'password.update', 'help.*'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user->is_super_admin && ! $user->school_id) {
            return redirect()->route('super.dashboard');
        }

        $school = Tenant::school();
        abort_unless($school, 403);
        $state = $school->accessState();
        View::share('access', ['state' => $state, 'days' => $school->daysLeft(), 'school' => $school]);

        if ($state === 'blocked') {
            auth()->logout();

            return redirect()->route('login')->withErrors(['email' => 'This school account is blocked. Please contact support.']);
        }
        // logins the package does not include (after a downgrade) cannot work
        if (! in_array($user->role, ['admin', 'accountant'], true) && (! $school->hasFeature('all_roles') || ($user->role === 'transport' && ! $school->hasFeature('transport')))) {
            auth()->logout();

            return redirect()->route('login')->withErrors(['email' => 'Your school\'s package does not include this login. Please ask your school admin.']);
        }
        // the package allows only so many logins: the oldest admins and users keep working, the rest cannot log in
        if (($allowed = $school->allowedUserIds()) !== null && ! in_array($user->id, $allowed, true)) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Your school\'s '.$school->plan->name.' package allows '.count($allowed).' login(s), and they are in use. Please ask your school admin to upgrade the package.']);
        }
        if ($request->routeIs(...self::ALWAYS)) {
            return $next($request);
        }
        if ($state === 'locked') {
            return redirect()->route('billing')->with('error', 'Choose a package to unlock the software.');
        }
        if ($state === 'expired' && ! $request->isMethodSafe()) {
            return redirect()->route('billing')->with('error', ($school->trial_ends_at && ! $school->plan_id ? 'Your free month has ended.' : 'Your package has ended.').' You can still view and print everything; choose a package to add or change records.');
        }

        return $next($request);
    }
}
