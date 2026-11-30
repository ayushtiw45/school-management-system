<?php

namespace App\Http\Controllers;

use App\Models\OnlineFeePayment;
use App\Models\Setting;
use App\Services\SchoolPayments;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** School → Parent Portal: the link for parents, and online fee payment into the school's own Razorpay account. */
class ParentPortalSettingsController extends Controller
{
    public function show()
    {
        $school = Tenant::school();

        return view('parent-portal.settings', [
            'school' => $school,
            'link' => route('parent.login', $school),
            'webhook' => route('parent.webhook', $school),
            'keyId' => Setting::get('rzp_key_id'),
            'hasSecret' => (bool) Setting::get('rzp_key_secret'),
            'hasWebhook' => (bool) Setting::get('rzp_webhook_secret'),
            'enabled' => Setting::get('parent_pay_enabled') === '1',
            'ready' => SchoolPayments::ready(),
            'online' => OnlineFeePayment::with(['student', 'payment'])->latest('id')->limit(30)->get(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'rzp_key_id' => ['nullable', 'string', 'max:60', 'regex:/^rzp_(test|live)_[A-Za-z0-9]+$/'],
            'rzp_key_secret' => ['nullable', 'string', 'max:100'],
            'rzp_webhook_secret' => ['nullable', 'string', 'max:100'],
        ], ['rzp_key_id.regex' => 'Key ID starts with rzp_live_ or rzp_test_.']);
        $enable = $request->boolean('parent_pay_enabled');
        if ($enable && ! ($data['rzp_key_id'] ?? null)) {
            return back()->withErrors(['rzp_key_id' => 'Enter your Razorpay Key ID to switch on online payment.']);
        }
        if ($enable && ! ($data['rzp_key_secret'] ?? null) && ! Setting::get('rzp_key_secret')) {
            return back()->withErrors(['rzp_key_secret' => 'Enter your Razorpay Key Secret to switch on online payment.']);
        }
        Setting::put('rzp_key_id', (string) ($data['rzp_key_id'] ?? ''));
        foreach (['rzp_key_secret', 'rzp_webhook_secret'] as $k) {
            if ($data[$k] ?? null) {
                Setting::put($k, trim($data[$k])); // blank = keep the saved secret
            }
        }
        Setting::put('parent_pay_enabled', $enable ? '1' : '0');

        return back()->with('success', 'Saved.'.($enable ? ' Parents can now pay fees online.' : ''));
    }
}
