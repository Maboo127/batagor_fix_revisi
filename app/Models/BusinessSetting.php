<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BusinessSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = Cache::remember('business_settings.all', 3600, function (): array {
            return static::query()
                ->get()
                ->mapWithKeys(fn (self $setting): array => [
                    $setting->key => self::castSettingValue($setting->value, $setting->type),
                ])
                ->all();
        });

        return $settings[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value, string $type = 'string', string $group = 'general', ?string $label = null): self
    {
        $storedValue = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        $setting = static::query()->updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $storedValue,
                'type' => $type,
                'group' => $group,
                'label' => $label,
            ], fn (mixed $v): bool => $v !== null)
        );

        Cache::forget('business_settings.all');

        return $setting;
    }

    public static function clearCache(): void
    {
        Cache::forget('business_settings.all');
    }

    protected static function castSettingValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
