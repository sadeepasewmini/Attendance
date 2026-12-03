<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHolidayRequest;
use App\Http\Requests\Admin\UpdateHolidayRequest;
use App\Models\Holiday;
use App\Services\HolidayService;
use App\Services\HolidaySyncService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(
        protected HolidayService $holidayService,
        protected HolidaySyncService $holidaySyncService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Holiday::class);

        $selectedCountry = strtoupper((string) $request->input('country', $this->holidaySyncService->getDefaultCountry()));
        $selectedRegion = $request->input('region') ?: null;
        $selectedCategory = $request->input('category') ?: null;

        $selectedYear = $request->input('year') === 'all'
            ? null
            : (int) $request->input('year', Carbon::now()->year);

        $statsYear = $selectedYear ?? Carbon::now()->year;

        // Ensure Sri Lanka official holidays are automatically loaded if none exist yet for that year
        if ($selectedCountry === 'LK' && Holiday::year($statsYear)->count() === 0 && ! $this->holidaySyncService->getLastSyncLog('LK', $statsYear)) {
            $this->holidaySyncService->syncCountryYear('LK', $statsYear, auth()->id());
        }

        $query = Holiday::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($selectedYear !== null) {
            $query->year($selectedYear);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->filled('date_from')) {
            $dateFrom = Carbon::parse($request->input('date_from'))->toDateString();
            $query->where(function ($q) use ($dateFrom) {
                $q->where('end_date', '>=', $dateFrom)
                    ->orWhere(function ($sub) use ($dateFrom) {
                        $sub->whereNull('end_date')->where('date', '>=', $dateFrom);
                    });
            });
        }

        if ($request->filled('date_to')) {
            $dateTo = Carbon::parse($request->input('date_to'))->toDateString();
            $query->where(function ($q) use ($dateTo) {
                $q->where('start_date', '<=', $dateTo)
                    ->orWhere(function ($sub) use ($dateTo) {
                        $sub->whereNull('start_date')->where('date', '<=', $dateTo);
                    });
            });
        }

        $sortOrder = $request->input('sort', 'asc') === 'desc' ? 'desc' : 'asc';
        $holidays = $query->orderBy('start_date', $sortOrder)
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString();

        $statsYear = $selectedYear ?? Carbon::now()->year;
        $stats = $this->holidayService->getSummaryStats($statsYear);
        $upcomingHolidays = $this->holidayService->getUpcomingHolidays(6);

        $calendarQuery = Holiday::active();
        if ($selectedYear !== null) {
            $calendarQuery->year($selectedYear);
        }
        $calendarHolidays = $calendarQuery->orderBy('start_date')->get();

        $availableYears = Holiday::query()
            ->selectRaw('DISTINCT YEAR(COALESCE(start_date, date)) as y')
            ->pluck('y')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->merge([Carbon::now()->year, Carbon::now()->year + 1])
            ->unique()
            ->sortDesc()
            ->values();

        $canManage = auth()->user()?->role === 'admin';
        $routePrefix = match (true) {
            request()->routeIs('super_admin.*') => 'super_admin',
            request()->routeIs('staff.*') => 'staff',
            request()->routeIs('employee.*') => 'employee',
            default => 'admin',
        };
        $indexRoute = route("{$routePrefix}.holidays.index");
        $eventsRoute = route("{$routePrefix}.holidays.events");
        $showRouteName = "{$routePrefix}.holidays.show";

        $supportedCountries = HolidaySyncService::SUPPORTED_COUNTRIES;
        $countryRegions = HolidaySyncService::COUNTRY_REGIONS;
        $lastSyncLog = $this->holidaySyncService->getLastSyncLog($selectedCountry, $statsYear);

        return view('admin.holidays.index', compact(
            'holidays',
            'stats',
            'upcomingHolidays',
            'calendarHolidays',
            'selectedYear',
            'statsYear',
            'availableYears',
            'canManage',
            'routePrefix',
            'indexRoute',
            'eventsRoute',
            'showRouteName',
            'selectedCountry',
            'selectedRegion',
            'selectedCategory',
            'supportedCountries',
            'countryRegions',
            'lastSyncLog'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Holiday::class);

        return view('admin.holidays.create');
    }

    public function store(StoreHolidayRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Holiday::class);

        $validated = $request->validated();
        $validated['created_by'] = auth()->id();

        $holiday = DB::transaction(function () use ($validated) {
            $holiday = Holiday::create($validated);

            $this->holidayService->logAudit(
                'holiday_created',
                $holiday,
                null,
                [
                    'name' => $holiday->name,
                    'type' => $holiday->type,
                    'start_date' => $holiday->start_date?->toDateString(),
                    'end_date' => $holiday->end_date?->toDateString(),
                    'status' => $holiday->status,
                ],
                "Created holiday: {$holiday->name} ({$holiday->formatted_period})"
            );

            $this->holidayService->recalculateDraftPayrollsForRanges([
                [$holiday->start_date, $holiday->end_date],
            ]);

            return $holiday;
        });

        if ($holiday->isActive()) {
            $this->holidayService->notifyEmployeesForHoliday($holiday, 'created');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Holiday '{$holiday->name}' has been created successfully.",
                'holiday' => $holiday,
            ]);
        }

        return redirect()->route('admin.holidays.index', ['year' => Carbon::parse($holiday->start_date)->year])
            ->with('success', "Holiday '{$holiday->name}' ({$holiday->formatted_period}) has been created successfully.");
    }

    public function show(Holiday $holiday): View|JsonResponse
    {
        Gate::authorize('view', $holiday);

        if (request()->wantsJson()) {
            return response()->json([
                'id' => $holiday->id,
                'name' => $holiday->name,
                'type' => $holiday->type,
                'type_label' => $holiday->type_label,
                'type_color' => $holiday->type_badge_color,
                'dot_color' => $holiday->calendar_dot_color,
                'start_date' => $holiday->start_date?->toDateString(),
                'end_date' => $holiday->end_date?->toDateString(),
                'formatted_period' => $holiday->formatted_period,
                'duration' => $holiday->duration,
                'status' => $holiday->status,
                'description' => $holiday->description,
                'created_by' => $holiday->creator?->name ?? 'System',
                'created_at' => $holiday->created_at?->format('d M Y H:i'),
            ]);
        }

        return view('admin.holidays.show', compact('holiday'));
    }

    public function edit(Holiday $holiday): View
    {
        Gate::authorize('update', $holiday);

        return view('admin.holidays.edit', compact('holiday'));
    }

    public function update(UpdateHolidayRequest $request, Holiday $holiday): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $holiday);

        $validated = $request->validated();

        $oldValues = [
            'name' => $holiday->name,
            'type' => $holiday->type,
            'start_date' => $holiday->start_date?->toDateString(),
            'end_date' => $holiday->end_date?->toDateString(),
            'status' => $holiday->status,
            'description' => $holiday->description,
        ];
        $oldStart = $holiday->start_date;
        $oldEnd = $holiday->end_date;

        DB::transaction(function () use ($holiday, $validated, $oldValues, $oldStart, $oldEnd) {
            $holiday->date = Carbon::parse($validated['start_date'])->toDateString();
            $holiday->update($validated);
            $holiday->refresh();

            $newValues = [
                'name' => $holiday->name,
                'type' => $holiday->type,
                'start_date' => $holiday->start_date?->toDateString(),
                'end_date' => $holiday->end_date?->toDateString(),
                'status' => $holiday->status,
                'description' => $holiday->description,
            ];

            $this->holidayService->logAudit(
                'holiday_updated',
                $holiday,
                $oldValues,
                $newValues,
                "Updated holiday: {$holiday->name} ({$holiday->formatted_period})"
            );

            $this->holidayService->recalculateDraftPayrollsForRanges([
                [$oldStart, $oldEnd],
                [$holiday->start_date, $holiday->end_date],
            ]);
        });

        if ($holiday->isActive()) {
            $this->holidayService->notifyEmployeesForHoliday($holiday, 'updated');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Holiday '{$holiday->name}' has been updated successfully.",
                'holiday' => $holiday,
            ]);
        }

        return redirect()->route('admin.holidays.index', ['year' => Carbon::parse($holiday->start_date)->year])
            ->with('success', "Holiday '{$holiday->name}' ({$holiday->formatted_period}) has been updated successfully.");
    }

    public function destroy(Holiday $holiday): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $holiday);

        $blockReason = $this->holidayService->hasFinalizedPayrollOrLockedPeriod($holiday);
        if ($blockReason) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $blockReason], 422);
            }

            return redirect()->route('admin.holidays.index')
                ->withErrors(['holiday' => $blockReason]);
        }

        $holidayName = $holiday->name;
        $period = $holiday->formatted_period;
        $oldStart = $holiday->start_date;
        $oldEnd = $holiday->end_date;

        DB::transaction(function () use ($holiday, $holidayName, $period, $oldStart, $oldEnd) {
            $this->holidayService->logAudit(
                'holiday_deleted',
                $holiday,
                [
                    'name' => $holiday->name,
                    'type' => $holiday->type,
                    'start_date' => $holiday->start_date?->toDateString(),
                    'end_date' => $holiday->end_date?->toDateString(),
                    'status' => $holiday->status,
                ],
                null,
                "Deleted holiday: {$holidayName} ({$period})"
            );

            $holiday->delete();

            $this->holidayService->recalculateDraftPayrollsForRanges([
                [$oldStart, $oldEnd],
            ]);
        });

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Holiday '{$holidayName}' ({$period}) has been deleted successfully.",
            ]);
        }

        return redirect()->route('admin.holidays.index')
            ->with('success', "Holiday '{$holidayName}' ({$period}) has been deleted successfully.");
    }

    /**
     * Synchronize public holidays for a selected country and year (Admin only).
     */
    public function sync(Request $request): RedirectResponse
    {
        Gate::authorize('create', Holiday::class);

        $validated = $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'set_default' => ['nullable', 'boolean'],
        ]);

        $country = strtoupper($validated['country']);
        $year = (int) $validated['year'];

        if ($request->boolean('set_default')) {
            $this->holidaySyncService->setDefaultCountry($country);
        }

        $result = $this->holidaySyncService->syncCountryYear($country, $year, $request->user()?->id);

        if (! $result['success']) {
            return redirect()->route('admin.holidays.index', ['country' => $country, 'year' => $year])
                ->with('error', "Holiday sync failed for {$country} ({$year}): {$result['error']}");
        }

        $sourceLabel = HolidaySyncService::formatSourceLabel($result['source']);

        return redirect()->route('admin.holidays.index', ['country' => $country, 'year' => $year])
            ->with('success', "Synced {$country} ({$year}) via {$sourceLabel}: {$result['imported']} imported, {$result['updated']} updated, {$result['unchanged']} unchanged.");
    }

    /**
     * JSON feed for calendar events.
     */
    public function calendarEvents(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Holiday::class);

        $year = (int) $request->input('year', Carbon::now()->year);
        $month = $request->filled('month') ? (int) $request->input('month') : null;
        $country = strtoupper((string) $request->input('country', $this->holidaySyncService->getDefaultCountry()));
        $region = $request->input('region') ?: null;
        $category = $request->input('category') ?: null;
        $typeFilter = $request->input('type') ?: null;

        if ($country === 'LK' && Holiday::year($year)->count() === 0 && ! $this->holidaySyncService->getLastSyncLog('LK', $year)) {
            $this->holidaySyncService->syncCountryYear('LK', $year, auth()->id());
        }

        $query = Holiday::active();

        if ($month) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $query->inRange($start, $end);
        } else {
            $query->year($year);
        }

        if ($typeFilter) {
            $query->where('type', $typeFilter);
        }

        $dbRows = $query->orderBy('start_date')->get();
        $countries = HolidaySyncService::SUPPORTED_COUNTRIES;
        $routePrefix = match (true) {
            request()->routeIs('super_admin.*') => 'super_admin',
            request()->routeIs('staff.*') => 'staff',
            request()->routeIs('employee.*') => 'employee',
            default => 'admin',
        };

        $filtered = $dbRows->filter(function (Holiday $h) use ($country, $region, $category) {
            $meta = $this->holidaySyncService->getHolidayMetadata($h);

            // Global/manual company holidays (country_code === null) always appear; otherwise must match selected country
            if ($meta['country_code'] !== null && $meta['country_code'] !== $country) {
                return false;
            }
            if ($region && $meta['region_code'] !== null && $meta['region_code'] !== $region) {
                return false;
            }
            if ($category && $meta['category'] !== $category) {
                return false;
            }

            return true;
        })->values();

        $events = $filtered->map(function (Holiday $h) use ($countries, $routePrefix) {
            $meta = $this->holidaySyncService->getHolidayMetadata($h);
            $cCode = $meta['country_code'] ?? $this->holidaySyncService->getDefaultCountry();

            return [
                'id' => $h->id,
                'title' => $h->name,
                'start' => $h->start_date?->toDateString(),
                'end' => $h->end_date ? Carbon::parse($h->end_date)->addDay()->toDateString() : $h->start_date?->toDateString(),
                'display_end' => $h->end_date?->toDateString(),
                'formatted_period' => $h->formatted_period,
                'duration' => $h->duration,
                'type' => $h->type,
                'type_label' => $h->type_label,
                'type_badge' => $h->type_badge_color,
                'color' => $h->calendar_dot_color,
                'description' => $h->description,
                'status' => $h->status,
                'country_code' => $meta['country_code'],
                'country_name' => $countries[$cCode] ?? $cCode,
                'region_code' => $meta['region_code'],
                'category' => $meta['category'],
                'import_source' => $meta['import_source'],
                'import_source_label' => HolidaySyncService::formatSourceLabel($meta['import_source']),
                'verification_status' => $meta['verification_status'],
                'show_url' => route("{$routePrefix}.holidays.show", $h),
            ];
        });

        Log::info('Holiday calendarEvents response', [
            'country' => $country,
            'region' => $region,
            'year' => $year,
            'month' => $month,
            'db_count' => $dbRows->count(),
            'returned_count' => $events->count(),
        ]);

        return response()->json($events);
    }
}
