<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    private static ?array $loaded = null;

    public static function values(): array
    {
        if (self::$loaded === null) {
            try {
                self::$loaded = Cache::rememberForever('scrollix.settings', fn () => self::query()->pluck('value', 'key')->all());
            } catch (Throwable) {
                self::$loaded = []; // table not migrated yet
            }
        }

        return self::$loaded;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::values();

        return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('scrollix.settings');
        self::$loaded = null;
    }

    /** Everything the layout needs for branding. */
    public static function brand(): array
    {
        $b = [];
        foreach (array_keys(config('scrollix.brand')) as $key) {
            $b[$key] = setting($key);
        }
        foreach (['color_primary', 'color_secondary'] as $c) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $b[$c])) {
                $b[$c] = config("scrollix.brand.$c");
            }
        }
        $b['theme'] = $b['theme'] === 'light' ? 'light' : 'dark';

        return $b;
    }
}
