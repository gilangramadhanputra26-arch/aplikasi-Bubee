<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'bubee_settings_all_v1';

    private static ?array $memoryCache = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function allCached(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        try {
            $all = Cache::remember(self::CACHE_KEY, now()->addHours(12), function () {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            $all = static::query()->pluck('value', 'key')->all();
        }

        return self::$memoryCache = $all;
    }

    public static function get(string $key, $default = null)
    {
        $all = static::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        static::clearCache();
    }

    public static function clearCache(): void
    {
        self::$memoryCache = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // Abaikan error cache saat bootstrap/migrasi awal
        }
    }
}
