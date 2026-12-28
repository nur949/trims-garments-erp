<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** People who work in several companies pick which one the panel shows. */
class CompanySwitchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['company' => ['required', 'integer', Rule::in($request->user()->companyIds())]]);
        CompanyContext::choose((int) $data['company']);

        // Records of the old company are not reachable any more, so land on a list page.
        return redirect()->to($request->user()->canDo('dashboard') ? route('admin.dashboard') : $request->user()->homeUrl());
    }
}
