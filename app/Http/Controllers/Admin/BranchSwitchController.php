<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchScope;
use Illuminate\Http\Request;

/** Head office accounts pick which branch of the company the panel shows. */
class BranchSwitchController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_if(BranchScope::locked(), 403);

        $data = $request->validate(['branch' => ['nullable', 'integer']]);
        $branch = isset($data['branch']) ? Branch::findOrFail($data['branch']) : null;
        BranchScope::choose($branch?->id);

        return back();
    }
}
