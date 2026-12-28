<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Navigation;
use App\Support\TemplatePages;
use Illuminate\Http\Request;

/** Template screens for menu options whose module is not built yet. */
class PageController extends Controller
{
    public function show(Request $request, string $page)
    {
        $module = app(Navigation::class)->moduleForPage($page);
        abort_unless($module && $request->user()->canDo($module), $module ? 403 : 404);

        if ($page === 'reports.index') {
            return view('admin.pages.reports', ['groups' => TemplatePages::reports()]);
        }

        $definition = TemplatePages::find($page);
        abort_unless($definition, 404);

        return view('admin.pages.template', ['page' => $definition, 'key' => $page]);
    }
}
