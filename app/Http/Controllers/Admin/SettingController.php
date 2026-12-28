<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Activity;
use App\Support\SecretSetting;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit(string $group = 'general')
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);

        return view('admin.settings', [
            'groups' => $groups,
            'current' => $group,
            'group' => $groups[$group],
            'values' => Setting::pluck('value', 'key'),
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);
        $fields = $groups[$group]['fields'];

        $request->validate(collect($fields)->map(fn ($f) => match ($f['type']) {
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'email' => 'nullable|email|max:190',
            'url' => 'nullable|url:http,https|max:500',
            'select' => ['required', Rule::in(array_keys($f['options']))],
            'number' => 'nullable|numeric|min:0|max:99999999',
            'toggle' => 'nullable|boolean',
            'textarea' => 'nullable|string|max:3000',
            'secret' => 'nullable|string|max:1000',
            default => 'nullable|string|max:500',
        })->all());

        foreach ($fields as $key => $field) {
            $setting = Setting::firstOrNew(['key' => $key]);

            if ($field['type'] === 'secret') {
                // Secrets are never sent back to the browser; an empty box keeps the saved one.
                if ($request->boolean("clear_$key")) {
                    $setting->value = null;
                } elseif ($request->filled($key)) {
                    $setting->value = SecretSetting::encrypt(trim((string) $request->input($key)));
                } else {
                    continue;
                }
            } elseif ($field['type'] === 'image') {
                if ($request->hasFile($key)) {
                    Uploader::delete($setting->value);
                    $setting->value = Uploader::store($request->file($key), 'settings');
                } elseif ($request->boolean("remove_$key")) {
                    Uploader::delete($setting->value);
                    $setting->value = null;
                } else {
                    continue;
                }
            } elseif ($field['type'] === 'toggle') {
                $setting->value = $request->boolean($key) ? '1' : '0';
            } else {
                $setting->value = $request->filled($key) ? clean_dashes(trim((string) $request->input($key))) : null;
            }

            $setting->save();
        }

        Cache::forget('site_settings');
        Activity::log('settings', 'Settings changed: '.$groups[$group]['title']);

        return back()->with('success', $groups[$group]['title'].' saved.');
    }
}
