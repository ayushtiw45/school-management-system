<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;

/** Website → "Book a free demo" form. */
class LeadController extends Controller
{
    public function create()
    {
        return view('site.book-demo');
    }

    public function store(Request $request)
    {
        if ($request->filled('website')) { // hidden field: only robots fill it
            return redirect()->route('demo.thanks');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'school_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:80'],
            'students' => ['nullable', 'string', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], ['phone.regex' => __('Enter a valid mobile number.')]);
        Lead::create($data + ['source' => in_array($request->input('source'), ['catalog', 'demo-page'], true) ? $request->input('source') : 'website']);

        return redirect()->route('demo.thanks');
    }

    public function thanks()
    {
        return view('site.book-demo', ['thanks' => true]);
    }
}
