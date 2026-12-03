<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceSetting;
use Illuminate\Support\Facades\Cache;

class FinanceSettings
{
    public const CACHE_KEY = 'finance_settings_cache';

    /** @var array<int, string> */
    public const ZERO_DECIMAL_CURRENCIES = ['JPY', 'KRW', 'VND'];

    /** @var array<string, mixed>|null */
    protected ?array $loaded = null;

    /**
     * Retrieve all settings as key-value pairs with caching.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        return $this->loaded = Cache::rememberForever(self::CACHE_KEY, function () {
            return FinanceSetting::all()->pluck('value', 'key')->toArray();
        });
    }

    /**
     * Get a setting value with fallback default.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Update or set a setting and flush the cache.
     */
    public function set(string $key, mixed $value, string $group = 'general', ?string $description = null): void
    {
        FinanceSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'group' => $group,
                'description' => $description,
            ]
        );

        $this->flushCache();
    }

    /**
     * Flush settings cache.
     */
    public function flushCache(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }

    public function getCurrencyCode(): string
    {
        return (string) $this->get('currency', 'LKR');
    }

    public function getCurrencySymbol(): string
    {
        return (string) $this->get('currency_symbol', 'Rs.');
    }

    public function isZeroDecimalCurrency(?string $currencyCode = null): bool
    {
        $code = strtoupper(trim($currencyCode ?? $this->getCurrencyCode()));

        return in_array($code, self::ZERO_DECIMAL_CURRENCIES, true);
    }

    public function getCurrencyDecimals(?string $currencyCode = null): int
    {
        return $this->isZeroDecimalCurrency($currencyCode) ? 0 : 2;
    }

    public function getFinancialYearStartMonth(): int
    {
        return (int) $this->get('fy_start_month', 4);
    }

    public function getAutoLockDays(): int
    {
        return (int) $this->get('auto_lock_days', 10);
    }

    public function getCorporateTaxRate(): float
    {
        return (float) $this->get('corporate_tax_rate', 30.00);
    }

    public function getEmployeeEpfRate(): float
    {
        return (float) $this->get('employee_epf_rate', 8.00);
    }

    public function getEmployerEpfRate(): float
    {
        return (float) $this->get('employer_epf_rate', 12.00);
    }

    public function getEmployeeEtfRate(): float
    {
        return (float) $this->get('employee_etf_rate', 0.00);
    }

    public function getEmployerEtfRate(): float
    {
        return (float) $this->get('employer_etf_rate', 3.00);
    }

    public function getOfficeShortfallPenaltyPercent(): float
    {
        return (float) $this->get('office_reduction_penalty_percent', 50.00);
    }

    public function getDefaultOtHourlyRate(): float
    {
        return (float) $this->get('default_ot_hourly_rate', 650.00);
    }

    public function getDefaultWeekendDailyRate(): float
    {
        return (float) $this->get('default_weekend_daily_rate', 5000.00);
    }

    public function getDefaultWfhDailyAllowance(): float
    {
        return (float) $this->get('default_wfh_daily_allowance', 2000.00);
    }

    public function getDefaultOvernightHourlyRate(): float
    {
        return (float) $this->get('default_overnight_hourly_rate', 750.00);
    }

    /**
     * Format a monetary amount using the active currency symbol/code.
     */
    public function formatMoney(float|int|string|null $amount, bool $showSymbol = true, ?int $decimals = null): string
    {
        $num = (float) ($amount ?? 0);
        $resolvedDecimals = $this->isZeroDecimalCurrency()
            ? 0
            : ($decimals ?? $this->getCurrencyDecimals());
        $formatted = number_format($num, $resolvedDecimals);

        if (! $showSymbol) {
            return $formatted;
        }

        $symbol = $this->getCurrencySymbol();

        return $symbol ? ($symbol.' '.$formatted) : $formatted;
    }
}
