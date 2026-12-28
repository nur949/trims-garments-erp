<?php

use App\Models\Setting;
use App\Support\CompanyContext;
use App\Support\Icon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('setting')) {
    /** Read a system setting (cached until settings change). */
    function setting(string $key, $default = null)
    {
        static $all = null;
        if ($all === null || app()->runningUnitTests()) {
            try {
                $all = Cache::rememberForever('site_settings', fn () => Schema::hasTable('settings')
                    ? Setting::pluck('value', 'key')->toArray() : []);
            } catch (Throwable) {
                $all = [];
            }
        }
        $value = $all[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }
}

if (! function_exists('media')) {
    /** Public URL for an uploaded file path, or null when empty. */
    function media(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return preg_match('#^https?://#', $path) ? $path : asset($path);
    }
}

if (! function_exists('logo_url')) {
    /** System logo, else the logo of the company being worked in. */
    function logo_url(): ?string
    {
        return media(setting('logo')) ?: media(CompanyContext::current()?->logo);
    }
}

if (! function_exists('brand_favicon')) {
    function brand_favicon(): string
    {
        return media(setting('favicon')) ?: (logo_url() ?: asset('favicon.svg'));
    }
}

if (! function_exists('icon')) {
    /** Inline SVG icon markup. */
    function icon(?string $name, string $class = 'icon'): string
    {
        return Icon::svg($name ?: 'circle', $class);
    }
}

if (! function_exists('number_bd')) {
    /** 1234567.5 as "1,234,567.50", or "12,34,567.50" with the south asian setting. */
    function number_bd($amount, int $decimals = 2): string
    {
        $amount = round((float) $amount, $decimals);
        if (setting('number_style') !== 'south_asian') {
            return number_format($amount, $decimals);
        }

        $negative = $amount < 0;
        [$whole, $fraction] = array_pad(explode('.', number_format(abs($amount), $decimals, '.', '')), 2, null);
        $last3 = substr($whole, -3);
        $rest = substr($whole, 0, -3);
        $grouped = $rest === '' ? $last3 : preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;

        return ($negative ? '-' : '').$grouped.($fraction !== null ? '.'.$fraction : '');
    }
}

if (! function_exists('money')) {
    /** Amount with a currency, for example "Tk 1,250.00" or "USD 82.50". Defaults to the company base currency. */
    function money($amount, ?string $currency = null): string
    {
        $currency ??= CompanyContext::current()?->base_currency ?? 'BDT';
        $label = $currency === 'BDT' ? 'Tk' : $currency;

        return $label.' '.number_bd($amount);
    }
}

if (! function_exists('qty')) {
    /** Quantity without trailing zeros: 12, 12.5, 0.375. */
    function qty($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ','), '0'), '.');
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($date): string
    {
        return $date ? Carbon::parse($date)->format(setting('date_format', 'd M Y')) : '';
    }
}

if (! function_exists('dhaka_time')) {
    /** Date with time in Dhaka time, for example "01 Nov 2026, 03:45 PM". */
    function dhaka_time($date, ?string $format = null): string
    {
        return $date ? $date->copy()->timezone('Asia/Dhaka')->format($format ?? setting('date_format', 'd M Y').', h:i A') : '';
    }
}

if (! function_exists('clean_dashes')) {
    /** Replace em and en dashes in user-facing copy (team design rule). */
    function clean_dashes(?string $text): string
    {
        return str_replace([' — ', '—', ' – ', '–'], [', ', ', ', ' - ', '-'], (string) $text);
    }
}

if (! function_exists('bd_phone')) {
    /** Normalise a Bangladeshi mobile number to 01XXXXXXXXX, or null when invalid. */
    function bd_phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }
}

if (! function_exists('lc_label')) {
    /** "Warehouse" to "warehouse" for "Add warehouse", but "LC" stays "LC". */
    function lc_label(string $label): string
    {
        return preg_match('/^[A-Z0-9 ]+$/', $label) ? $label : mb_strtolower($label);
    }
}

if (! function_exists('lines')) {
    /** Split a multi-line setting into trimmed, non-empty lines. */
    function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text)), 'strlen'));
    }
}
