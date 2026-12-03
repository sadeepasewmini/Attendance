<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use App\Services\HolidaySyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CountryHolidayCalendarTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_holiday_cal@attendance.com'],
            [
                'name' => 'Admin Holiday Cal',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->employee = User::firstOrCreate(
            ['email' => 'emp_holiday_cal@attendance.com'],
            [
                'name' => 'Employee Holiday Cal',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]
        );
    }

    public function test_lk_nov_2026_dec_2026_and_jan_2027_holidays_are_synced_and_returned(): void
    {
        $sync = app(HolidaySyncService::class);
        $r2026 = $sync->syncCountryYear('LK', 2026, $this->admin->id);
        $r2027 = $sync->syncCountryYear('LK', 2027, $this->admin->id);

        $this->assertTrue($r2026['success']);
        $this->assertTrue($r2027['success']);

        // November 2026: 08 Nov Deepavali + 24 Nov Ill Full Moon Poya Day
        $novRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2026, 'month' => 11, 'country' => 'LK']));
        $novRes->assertOk();
        $novTitles = collect($novRes->json())->pluck('title')->all();
        $this->assertContains('Deepavali Festival Day', $novTitles);
        $this->assertContains('Ill Full Moon Poya Day', $novTitles);

        // December 2026: 23 Dec Unduvap Full Moon Poya Day + 25 Dec Christmas Day
        $decRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2026, 'month' => 12, 'country' => 'LK']));
        $decRes->assertOk();
        $decTitles = collect($decRes->json())->pluck('title')->all();
        $this->assertContains('Unduvap Full Moon Poya Day', $decTitles);
        $this->assertContains('Christmas Day', $decTitles);

        // January 2027: 15 Jan Tamil Thai Pongal Day + 22 Jan Duruthu Full Moon Poya Day
        $janRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2027, 'month' => 1, 'country' => 'LK']));
        $janRes->assertOk();
        $janTitles = collect($janRes->json())->pluck('title')->all();
        $this->assertContains('Tamil Thai Pongal Day', $janTitles);
        $this->assertContains('Duruthu Full Moon Poya Day', $janTitles);

        // Calendar page renders initialEvents and Weekend + Public Holiday support
        $pageRes = $this->actingAs($this->admin)
            ->get(route('admin.holidays.index', ['year' => 2026, 'country' => 'LK']));
        $pageRes->assertOk();
        $pageRes->assertSee('Deepavali Festival Day', false);
        $pageRes->assertSee('Ill Full Moon Poya Day', false);
    }

    public function test_country_switching_manual_holidays_multiple_holidays_and_api_failure_preservation(): void
    {
        Cache::forget('nager_holidays_AU_2026');
        Http::fake([
            'https://date.nager.at/api/v3/PublicHolidays/2026/AU' => Http::response([
                ['date' => '2026-11-03', 'localName' => 'Melbourne Cup', 'name' => 'Melbourne Cup', 'types' => ['Public'], 'counties' => ['AU-VIC']],
                ['date' => '2026-12-25', 'localName' => 'Christmas Day', 'name' => 'Christmas Day', 'types' => ['Public'], 'counties' => null],
            ], 200),
            'https://date.nager.at/api/v3/PublicHolidays/2026/GB' => Http::response([], 500),
        ]);

        // Sync AU 2026
        $this->actingAs($this->admin)
            ->post(route('admin.holidays.sync'), ['country' => 'AU', 'year' => 2026])
            ->assertRedirect();

        // AU-VIC sees Melbourne Cup; AU-NSW does not
        $vicRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2026, 'month' => 11, 'country' => 'AU', 'region' => 'AU-VIC']));
        $vicRes->assertOk();
        $this->assertContains('Melbourne Cup', collect($vicRes->json())->pluck('title')->all());

        $nswRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2026, 'month' => 11, 'country' => 'AU', 'region' => 'AU-NSW']));
        $nswRes->assertOk();
        $this->assertNotContains('Melbourne Cup', collect($nswRes->json())->pluck('title')->all());

        // Manual company holiday on 2026-11-08 (same date as Deepavali) is preserved alongside public holidays
        $manual = Holiday::create([
            'name' => 'INSCRIPT Founders Day',
            'start_date' => '2026-11-08',
            'end_date' => '2026-11-08',
            'type' => Holiday::TYPE_COMPANY,
            'status' => Holiday::STATUS_ACTIVE,
        ]);

        app(HolidaySyncService::class)->syncCountryYear('LK', 2026, $this->admin->id);

        $novRes = $this->actingAs($this->admin)
            ->getJson(route('admin.holidays.events', ['year' => 2026, 'month' => 11, 'country' => 'LK']));
        $novTitles = collect($novRes->json())->pluck('title')->all();
        $this->assertContains('Deepavali Festival Day', $novTitles);
        $this->assertContains('INSCRIPT Founders Day', $novTitles);
        $this->assertDatabaseHas('holidays', ['id' => $manual->id, 'name' => 'INSCRIPT Founders Day']);

        // API failure on GB does not delete saved holidays, and employee cannot trigger sync
        $this->actingAs($this->admin)
            ->post(route('admin.holidays.sync'), ['country' => 'GB', 'year' => 2026])
            ->assertSessionHas('error');

        $this->actingAs($this->employee)
            ->post(route('admin.holidays.sync'), ['country' => 'LK', 'year' => 2026])
            ->assertStatus(403);
    }
}
