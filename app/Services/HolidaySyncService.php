<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HolidaySyncService
{
    public const DEFAULT_COUNTRY = 'LK';

    public const SOURCE_LABELS = [
        'sl_moha_official' => 'Official Government Calendar',
        'nager_v3' => 'Nager.Date API',
        'manual' => 'Manual Entry',
    ];

    public static function formatSourceLabel(?string $source): string
    {
        $key = strtolower(trim((string) $source));

        return self::SOURCE_LABELS[$key] ?? ucwords(str_replace('_', ' ', $key ?: 'manual'));
    }

    public const SUPPORTED_COUNTRIES = [
        'LK' => 'Sri Lanka',
        'AU' => 'Australia',
        'GB' => 'United Kingdom',
        'US' => 'United States',
        'IN' => 'India',
        'CA' => 'Canada',
    ];

    public const COUNTRY_REGIONS = [
        'AU' => [
            'AU-NSW' => 'New South Wales',
            'AU-VIC' => 'Victoria',
            'AU-QLD' => 'Queensland',
            'AU-WA' => 'Western Australia',
            'AU-SA' => 'South Australia',
        ],
        'US' => [
            'US-CA' => 'California',
            'US-TX' => 'Texas',
            'US-NY' => 'New York',
            'US-FL' => 'Florida',
        ],
        'CA' => [
            'CA-ON' => 'Ontario',
            'CA-BC' => 'British Columbia',
            'CA-QC' => 'Quebec',
            'CA-AB' => 'Alberta',
        ],
    ];

    public function getDefaultCountry(): string
    {
        $code = strtoupper(trim((string) Setting::get('holiday_default_country', self::DEFAULT_COUNTRY)));

        return array_key_exists($code, self::SUPPORTED_COUNTRIES) ? $code : self::DEFAULT_COUNTRY;
    }

    public function setDefaultCountry(string $countryCode): string
    {
        $code = strtoupper(trim($countryCode));
        if (! array_key_exists($code, self::SUPPORTED_COUNTRIES)) {
            $code = self::DEFAULT_COUNTRY;
        }
        Setting::set('holiday_default_country', $code, 'holidays');

        return $code;
    }

    /**
     * Get metadata stored for a holiday (country_code, region_code, category, import_source, verification_status, is_manual).
     *
     * @return array{country_code: ?string, region_code: ?string, category: string, import_source: string, verification_status: string, is_manual: bool}
     */
    public function getHolidayMetadata(Holiday $holiday): array
    {
        $raw = Setting::get("holiday_meta:{$holiday->id}");
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return [
                'country_code' => null,
                'region_code' => null,
                'category' => $holiday->type === Holiday::TYPE_COMPANY ? 'company' : ($holiday->type === Holiday::TYPE_SPECIAL ? 'special' : 'public'),
                'import_source' => 'manual',
                'verification_status' => 'verified',
                'is_manual' => true,
            ];
        }

        return [
            'country_code' => $decoded['country_code'] ?? null,
            'region_code' => $decoded['region_code'] ?? null,
            'category' => $decoded['category'] ?? 'public',
            'import_source' => $decoded['import_source'] ?? 'manual',
            'verification_status' => $decoded['verification_status'] ?? 'verified',
            'is_manual' => (bool) ($decoded['is_manual'] ?? true),
        ];
    }

    public function saveHolidayMetadata(Holiday $holiday, array $meta): void
    {
        $payload = [
            'country_code' => ! empty($meta['country_code']) ? strtoupper((string) $meta['country_code']) : null,
            'region_code' => ! empty($meta['region_code']) ? (string) $meta['region_code'] : null,
            'category' => (string) ($meta['category'] ?? 'public'),
            'import_source' => (string) ($meta['import_source'] ?? 'manual'),
            'verification_status' => (string) ($meta['verification_status'] ?? 'verified'),
            'is_manual' => (bool) ($meta['is_manual'] ?? false),
            'external_key' => $meta['external_key'] ?? null,
            'last_synced_at' => $meta['last_synced_at'] ?? now()->toIso8601String(),
        ];

        Setting::set("holiday_meta:{$holiday->id}", json_encode($payload), 'holiday_meta');
    }

    /**
     * Synchronize public holidays for a country & year using Nager.Date API v3
     * and authoritative Sri Lankan Government Calendar fallback when needed.
     *
     * @return array{success: bool, country: string, year: int, source: string, http_status: ?int, imported: int, updated: int, unchanged: int, error: ?string}
     */
    public function syncCountryYear(string $countryCode, int $year, ?int $actorUserId = null): array
    {
        $country = strtoupper(trim($countryCode));
        $apiStatus = null;
        $apiError = null;
        $items = [];
        $source = 'nager_v3';

        Log::info('Holiday sync started', [
            'country' => $country,
            'year' => $year,
        ]);

        // 1. Try Nager.Date API v3 (cached for 6 hours on success)
        $cacheKey = "nager_holidays_{$country}_{$year}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && count($cached) > 0) {
            $items = $cached;
            $apiStatus = 200;
        } else {
            try {
                $url = "https://date.nager.at/api/v3/PublicHolidays/{$year}/{$country}";
                $response = Http::timeout(8)->acceptJson()->get($url);
                $apiStatus = $response->status();

                Log::info('Holiday external API response', [
                    'country' => $country,
                    'year' => $year,
                    'url' => $url,
                    'http_status' => $apiStatus,
                ]);

                if ($response->successful() && $apiStatus === 200) {
                    $json = $response->json();
                    if (is_array($json) && count($json) > 0) {
                        $items = $this->normalizeNagerItems($json, $country);
                        Cache::put($cacheKey, $items, now()->addHours(6));
                    }
                } elseif ($apiStatus === 204) {
                    $apiError = "Provider returned 204 No Content for {$country}/{$year}.";
                } else {
                    $apiError = "Provider returned HTTP {$apiStatus} for {$country}/{$year}.";
                }
            } catch (\Throwable $e) {
                $apiError = $e->getMessage();
                Log::warning('Holiday external API request failed', [
                    'country' => $country,
                    'year' => $year,
                    'error' => $apiError,
                ]);
            }
        }

        // 2. Authoritative Sri Lanka Official Government Calendar (covers LK where Nager returns 204/incomplete)
        if ($country === 'LK') {
            $officialLk = $this->getOfficialSriLankaHolidays($year);
            if (count($officialLk) > 0) {
                $items = $officialLk;
                $source = 'sl_moha_official';
                $apiError = null;
            }
        }

        if (count($items) === 0) {
            $logEntry = [
                'country' => $country,
                'year' => $year,
                'source' => $source,
                'http_status' => $apiStatus,
                'status' => 'failed',
                'imported' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'error' => $apiError ?: "No holiday data available for {$country} in {$year}.",
                'synced_at' => now()->toIso8601String(),
            ];
            $this->recordSyncLog($country, $year, $logEntry);

            return [
                'success' => false,
                'country' => $country,
                'year' => $year,
                'source' => $source,
                'http_status' => $apiStatus,
                'imported' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'error' => $logEntry['error'],
            ];
        }

        $imported = 0;
        $updated = 0;
        $unchanged = 0;

        DB::transaction(function () use ($items, $country, $source, $actorUserId, &$imported, &$updated, &$unchanged) {
            foreach ($items as $item) {
                $dateStr = Carbon::parse($item['date'])->toDateString();
                $name = trim((string) $item['name']);
                $region = $item['region_code'] ?? null;
                $category = $item['category'] ?? 'public';
                $verification = $item['verification_status'] ?? 'verified';

                // Match existing holiday on same date + same normalized name (or same external_key)
                $existing = Holiday::whereDate('start_date', $dateStr)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->first();

                if ($existing) {
                    $meta = $this->getHolidayMetadata($existing);
                    if ($meta['is_manual']) {
                        $unchanged++;

                        continue;
                    }

                    $changed = $existing->description !== ($item['description'] ?? $existing->description)
                        || $meta['country_code'] !== $country
                        || $meta['region_code'] !== $region
                        || $meta['verification_status'] !== $verification;

                    if ($changed) {
                        $existing->update([
                            'description' => $item['description'] ?? $existing->description,
                        ]);
                        $this->saveHolidayMetadata($existing, [
                            'country_code' => $country,
                            'region_code' => $region,
                            'category' => $category,
                            'import_source' => $source,
                            'verification_status' => $verification,
                            'is_manual' => false,
                            'external_key' => "{$source}:{$country}:{$dateStr}:".mb_strtolower($name),
                        ]);
                        $updated++;
                    } else {
                        $unchanged++;
                    }

                    continue;
                }

                $holiday = Holiday::create([
                    'name' => $name,
                    'start_date' => $dateStr,
                    'end_date' => $dateStr,
                    'date' => $dateStr,
                    'type' => Holiday::TYPE_PUBLIC,
                    'description' => $item['description'] ?? "Official Public Holiday ({$country})",
                    'status' => Holiday::STATUS_ACTIVE,
                    'created_by' => $actorUserId,
                ]);

                $this->saveHolidayMetadata($holiday, [
                    'country_code' => $country,
                    'region_code' => $region,
                    'category' => $category,
                    'import_source' => $source,
                    'verification_status' => $verification,
                    'is_manual' => false,
                    'external_key' => "{$source}:{$country}:{$dateStr}:".mb_strtolower($name),
                ]);

                $imported++;
            }
        });

        Log::info('Holiday sync completed', [
            'country' => $country,
            'year' => $year,
            'source' => $source,
            'imported' => $imported,
            'updated' => $updated,
            'unchanged' => $unchanged,
        ]);

        $this->recordSyncLog($country, $year, [
            'country' => $country,
            'year' => $year,
            'source' => $source,
            'http_status' => $apiStatus,
            'status' => 'success',
            'imported' => $imported,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'error' => null,
            'synced_at' => now()->toIso8601String(),
        ]);

        return [
            'success' => true,
            'country' => $country,
            'year' => $year,
            'source' => $source,
            'http_status' => $apiStatus,
            'imported' => $imported,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'error' => null,
        ];
    }

    public function getLastSyncLog(string $countryCode, int $year): ?array
    {
        $raw = Setting::get("holiday_sync_log:{$countryCode}:{$year}");
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : null;
    }

    protected function recordSyncLog(string $countryCode, int $year, array $entry): void
    {
        Setting::set("holiday_sync_log:{$countryCode}:{$year}", json_encode($entry), 'holiday_sync');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeNagerItems(array $json, string $country): array
    {
        $normalized = [];
        foreach ($json as $row) {
            if (empty($row['date']) || empty($row['name'])) {
                continue;
            }
            $types = is_array($row['types'] ?? null) ? $row['types'] : ['Public'];
            if (! in_array('Public', $types, true) && ! in_array('Bank', $types, true)) {
                continue;
            }
            $counties = is_array($row['counties'] ?? null) ? $row['counties'] : [];
            $region = count($counties) === 1 ? $counties[0] : null;

            $normalized[] = [
                'date' => $row['date'],
                'name' => $row['name'],
                'region_code' => $region,
                'category' => in_array('Public', $types, true) ? 'public' : 'bank',
                'verification_status' => 'verified',
                'description' => ($row['localName'] ?? $row['name']).' ('.implode(', ', $types).')',
            ];
        }

        return $normalized;
    }

    /**
     * Authoritative Sri Lanka (LK) Official Government Public & Poya Holidays (2026 & 2027).
     * Reference: https://documents.gov.lk/view/calander/2026/2026_E.pdf
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getOfficialSriLankaHolidays(int $year): array
    {
        $datasets = [
            2026 => [
                ['date' => '2026-01-03', 'name' => 'Duruthu Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday (MOHA 2026 Calendar).'],
                ['date' => '2026-01-15', 'name' => 'Tamil Thai Pongal Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-02-01', 'name' => 'Navam Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-02-04', 'name' => 'National Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Sri Lanka Independence Day – Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-02-15', 'name' => 'Mahasivarathri Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-03-02', 'name' => 'Medin Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-03-21', 'name' => 'Id-Ul-Fitr (Ramazan Festival Day)', 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public & Bank Holiday (subject to lunar sighting).'],
                ['date' => '2026-04-01', 'name' => 'Bak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-04-03', 'name' => 'Good Friday', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-04-13', 'name' => 'Day prior to Sinhala & Tamil New Year Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-04-14', 'name' => 'Sinhala & Tamil New Year Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-05-01', 'name' => 'May Day / Vesak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-05-02', 'name' => 'Day following Vesak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2026-05-28', 'name' => 'Id-Ul-Alha (Hadji Festival Day)', 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public & Bank Holiday (subject to lunar sighting).'],
                ['date' => '2026-05-30', 'name' => 'Adhi Poson Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-06-29', 'name' => 'Poson Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-07-29', 'name' => 'Esala Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-08-26', 'name' => "Milad-Un-Nabi (Holy Prophet's Birthday)", 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday (subject to lunar sighting).'],
                ['date' => '2026-08-27', 'name' => 'Nikini Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-09-26', 'name' => 'Binara Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-10-25', 'name' => 'Vap Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2026-11-08', 'name' => 'Deepavali Festival Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday (MOHA 2026 Calendar).'],
                ['date' => '2026-11-24', 'name' => 'Ill Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday (MOHA 2026 Calendar).'],
                ['date' => '2026-12-23', 'name' => 'Unduvap Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday (MOHA 2026 Calendar).'],
                ['date' => '2026-12-25', 'name' => 'Christmas Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
            ],
            2027 => [
                ['date' => '2027-01-15', 'name' => 'Tamil Thai Pongal Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-01-22', 'name' => 'Duruthu Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-02-04', 'name' => 'National Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Sri Lanka Independence Day – Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-02-20', 'name' => 'Navam Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-03-06', 'name' => 'Mahasivarathri Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-03-10', 'name' => 'Id-Ul-Fitr (Ramazan Festival Day)', 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public & Bank Holiday (subject to lunar sighting).'],
                ['date' => '2027-03-22', 'name' => 'Medin Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-03-26', 'name' => 'Good Friday', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-04-13', 'name' => 'Day prior to Sinhala & Tamil New Year Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-04-14', 'name' => 'Sinhala & Tamil New Year Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-04-20', 'name' => 'Bak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-05-01', 'name' => 'May Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-05-17', 'name' => 'Id-Ul-Alha (Hadji Festival Day)', 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public & Bank Holiday (subject to lunar sighting).'],
                ['date' => '2027-05-20', 'name' => 'Vesak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-05-21', 'name' => 'Day following Vesak Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
                ['date' => '2027-06-18', 'name' => 'Poson Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-07-18', 'name' => 'Esala Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-08-15', 'name' => "Milad-Un-Nabi (Holy Prophet's Birthday)", 'category' => 'public', 'verification_status' => 'tentative', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday (subject to lunar sighting).'],
                ['date' => '2027-08-17', 'name' => 'Nikini Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-09-15', 'name' => 'Binara Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-10-15', 'name' => 'Vap Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-10-28', 'name' => 'Deepavali Festival Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-11-13', 'name' => 'Ill Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-12-13', 'name' => 'Unduvap Full Moon Poya Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public & Bank Holiday.'],
                ['date' => '2027-12-25', 'name' => 'Christmas Day', 'category' => 'public', 'verification_status' => 'verified', 'description' => 'Official Sri Lanka Public, Bank & Mercantile Holiday.'],
            ],
        ];

        return $datasets[$year] ?? [];
    }
}
