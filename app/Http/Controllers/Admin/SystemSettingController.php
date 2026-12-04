<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Support\Settings;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function edit()
    {
        $groups = SystemSetting::query()
            ->orderBy('group')
            ->orderBy('label')
            ->get()
            ->groupBy('group');

        return view('admin.settings.edit', compact('groups'));
    }

    public function update(Request $request)
    {
        $settings = $request->input('settings', []);

        foreach ($settings as $key => $value) {
            Settings::set($key, $value);
        }

        // Checkboxes not present when unchecked
        SystemSetting::query()
            ->where('type', 'boolean')
            ->get()
            ->each(function (SystemSetting $setting) use ($settings) {
                if (! array_key_exists($setting->key, $settings)) {
                    Settings::set($setting->key, false);
                }
            });

        Settings::flush();

        return back()->with('success', 'Settings saved.');
    }
}
