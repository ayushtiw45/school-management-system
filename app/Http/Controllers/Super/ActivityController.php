<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\ActivityController as SchoolActivity;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        return view('super.activity', [
            'logs' => SchoolActivity::filtered($request, $request->integer('school_id') ?: null),
            'schools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
