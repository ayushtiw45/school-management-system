<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Parent portal of one school: the school must be active and have the portal; the parent must be logged in (except the login page). */
class ParentPortal
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $school = $request->route('school');
        abort_unless($school instanceof School && $school->accessState() === 'active' && $school->hasFeature('parent_portal'), 404);
        Tenant::set($school);

        if ($mode !== 'guest' && empty($request->session()->get('parent.'.$school->id.'.ids'))) {
            return redirect()->route('parent.login', $school);
        }

        return $next($request);
    }
}
