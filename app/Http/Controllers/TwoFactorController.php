<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Two-step login for the owner: password, then the 6-digit code from an authenticator app (or a recovery code). */
class TwoFactorController extends Controller
{
    public function challenge(Request $request)
    {
        $p = $request->session()->get('two_factor');
        if (! $p || time() - $p['at'] > 600) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function verify(Request $request)
    {
        $p = $request->session()->get('two_factor');
        if (! $p || time() - $p['at'] > 600) {
            return redirect()->route('login')->withErrors(['email' => 'Please log in again.']);
        }
        $key = 'two-factor:'.$p['id'];
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many wrong codes. Wait '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).']);
        }
        $user = User::findOrFail($p['id']);
        $code = trim((string) $request->input('code'));
        $ok = Totp::verify(Crypt::decryptString($user->two_factor_secret), $code);
        if (! $ok && $code !== '') {
            $codes = json_decode(Crypt::decryptString((string) $user->two_factor_recovery), true) ?: [];
            $i = array_search(strtoupper($code), $codes, true);
            if ($i !== false) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery' => Crypt::encryptString(json_encode(array_values($codes)))])->save();
                $ok = true;
            }
        }
        if (! $ok) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'Wrong code. Use the 6-digit code shown in your authenticator app now.']);
        }
        RateLimiter::clear($key);
        $request->session()->forget('two_factor');
        Auth::loginUsingId($user->id, $p['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('super.dashboard'));
    }

    // ---------------- owner panel → Security ----------------

    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $request->session()->get('two_factor_setup');

        return view('super.security', [
            'enabled' => (bool) $user->two_factor_confirmed_at,
            'secret' => $pending,
            'uri' => $pending ? Totp::uri($pending, $user->email, 'TDS School Owner') : null,
            'codes' => $request->session()->get('two_factor_codes'),
        ]);
    }

    public function start(Request $request)
    {
        $request->session()->put('two_factor_setup', Totp::secret());

        return redirect()->route('super.security');
    }

    public function confirm(Request $request)
    {
        $secret = $request->session()->get('two_factor_setup');
        abort_unless($secret, 404);
        if (! Totp::verify($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Wrong code. Type the 6-digit code shown in the app now.']);
        }
        $codes = collect(range(1, 8))->map(fn () => strtoupper(Str::random(4).'-'.Str::random(4)))->all();
        $request->user()->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery' => Crypt::encryptString(json_encode($codes)),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $request->session()->forget('two_factor_setup');

        return redirect()->route('super.security')->with('two_factor_codes', $codes)->with('success', 'Two-step login is on. Save the recovery codes below.');
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Wrong password.']);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();

        return back()->with('success', 'Two-step login is off.');
    }
}
