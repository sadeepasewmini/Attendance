<?php

use App\Services\Finance\FinanceSettings;

if (! function_exists('finance_settings')) {
    /**
     * Get the singleton FinanceSettings service instance.
     */
    function finance_settings(): FinanceSettings
    {
        return app(FinanceSettings::class);
    }
}

if (! function_exists('finance_setting')) {
    /**
     * Get a finance setting value by key with optional default.
     */
    function finance_setting(string $key, mixed $default = null): mixed
    {
        return finance_settings()->get($key, $default);
    }
}

if (! function_exists('finance_currency_code')) {
    /**
     * Get the active ISO currency code from Finance Settings.
     */
    function finance_currency_code(): string
    {
        return finance_settings()->getCurrencyCode();
    }
}

if (! function_exists('finance_currency_symbol')) {
    /**
     * Get the active currency symbol from Finance Settings.
     */
    function finance_currency_symbol(): string
    {
        return finance_settings()->getCurrencySymbol();
    }
}

if (! function_exists('finance_currency_decimals')) {
    /**
     * Get the default display decimal places for the active currency.
     */
    function finance_currency_decimals(): int
    {
        return finance_settings()->getCurrencyDecimals();
    }
}

if (! function_exists('finance_money')) {
    /**
     * Format a monetary amount using the active finance setting currency symbol.
     */
    function finance_money(float|int|string|null $amount, ?int $decimals = null, bool $showSymbol = true): string
    {
        return finance_settings()->formatMoney($amount, $showSymbol, $decimals);
    }
}

if (! function_exists('finance_money_raw')) {
    /**
     * Format a monetary amount without symbol or thousands separators for CSV exports.
     */
    function finance_money_raw(float|int|string|null $amount, ?int $decimals = null): string
    {
        $settings = finance_settings();
        $resolvedDecimals = $settings->isZeroDecimalCurrency()
            ? 0
            : ($decimals ?? $settings->getCurrencyDecimals());

        return number_format((float) ($amount ?? 0), $resolvedDecimals, '.', '');
    }
}

if (! function_exists('money')) {
    /**
     * Format a monetary amount using the active finance setting currency symbol.
     */
    function money(float|int|string|null $amount, bool $showSymbol = true, ?int $decimals = null): string
    {
        return finance_settings()->formatMoney($amount, $showSymbol, $decimals);
    }
}
