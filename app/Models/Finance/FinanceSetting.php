<?php

namespace App\Models\Finance;

use App\Services\Finance\FinanceSettings;
use Illuminate\Database\Eloquent\Model;

class FinanceSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            app(FinanceSettings::class)->flushCache();
        });

        static::deleted(function () {
            app(FinanceSettings::class)->flushCache();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return app(FinanceSettings::class)->get($key, $default);
    }

    public static function set(string $key, mixed $value, string $group = 'general', ?string $description = null): self
    {
        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'group' => $group,
                'description' => $description,
            ]
        );

        app(FinanceSettings::class)->flushCache();

        return $setting;
    }
}
