<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = Cache::remember('system_settings_map', 60, function () {
            return SystemSetting::query()->pluck('value', 'key')->all();
        });

        if (! array_key_exists($key, $settings)) {
            return $default;
        }

        $row = SystemSetting::query()->where('key', $key)->first();

        return $row ? $row->castedValue() : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $setting = SystemSetting::query()->where('key', $key)->first();

        if (! $setting) {
            return;
        }

        if ($setting->type === 'boolean') {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        } elseif ($setting->type === 'json' && is_array($value)) {
            $value = json_encode($value);
        }

        $setting->update(['value' => (string) $value]);
        Cache::forget('system_settings_map');
    }

    public static function flush(): void
    {
        Cache::forget('system_settings_map');
    }
}
