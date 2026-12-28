<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Light, dark or follow the device. Kept on the account so it follows the person to other devices. */
class ThemeController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['theme' => ['required', Rule::in(User::THEMES)]]);
        $request->user()->forceFill(['theme' => $data['theme']])->saveQuietly();

        return response()->json(['theme' => $data['theme']]);
    }
}
