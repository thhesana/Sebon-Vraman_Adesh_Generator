<?php

namespace App\Models;

use App\Support\NepaliDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One employee's row of an international TADA batch (table International_tada).
 *
 * `totalday` is a COMPUTED column in SQL Server: it is deliberately not fillable and is
 * never written; use the `days` accessor instead.
 */
class InternationalTada extends Model
{
    protected $table = 'International_tada';

    protected $primaryKey = 'International_tada_id';

    public $timestamps = false;

    protected $fillable = [
        'Batch_id', 'fiscal_year_master_id', 'Chalani_id', 'form_date', 'EmpPersonalCode',
        'Country_id', 'City_id', 'travel_objective', 'travelDateStart', 'travelDateEnd', 'travelDateStartBS', 'travelDateEndBS',
        'TadaDefinerMasterBylevel_id', 'totalUSdrecevid', 'DressAllowance', 'createdBy',
        'createddate', 'tadaverifier_id', 'allowance_type', 'host_receiving50', 'sponsored_dates',
        'exchange_rate_date',
    ];

    // allowance_type (database/sql/international_allowance_type.sql), chosen first on the add page.
    public const TYPE_GENERAL = 1;    // General & 33%: level rate, +33% in an extra33percent_country
    public const TYPE_HALF = 2;       // 50% Receiving Country: 50% of the level rate, no 33% extra
    public const TYPE_SPONSORED = 3;  // Host / Sponsored Country: per date, sponsored dates pay a flat USD 25
                                      // (database/sql/international_sponsored.sql)

    /** USD paid per (whole) day covered by the host / sponsor (Type c), whatever the level; a half day pays half. */
    public const SPONSORED_USD_PER_DAY = 25.0;

    public const TYPE_LABELS = [
        self::TYPE_GENERAL => 'General and 33% Extra Allowance',
        self::TYPE_HALF => '50% Receiving Country',
        self::TYPE_SPONSORED => 'Host / Sponsored Country',
    ];

    /** Letter shown before a type's label on screen (1 → a, 2 → b, 3 → c); the stored value stays numeric. */
    public static function allowanceTypeLetter(int $type): string
    {
        return chr(ord('a') + max($type, 1) - 1);
    }

    /** Types that can be saved today. */
    public const SAVABLE_TYPES = [self::TYPE_GENERAL, self::TYPE_HALF, self::TYPE_SPONSORED];

    /**
     * Which country / city list a type uses: Type c follows Type b when the host is a 50% receiving
     * country, otherwise Type a.
     */
    public static function listTypeFor(int $type, bool $host50): int
    {
        if ($type === self::TYPE_SPONSORED) {
            return $host50 ? self::TYPE_HALF : self::TYPE_GENERAL;
        }

        return $type;
    }

    protected $casts = [
        'fiscal_year_master_id' => 'integer',
        'Chalani_id' => 'integer',
        'Country_id' => 'integer',
        'City_id' => 'integer',
        'TadaDefinerMasterBylevel_id' => 'integer',
        'tadaverifier_id' => 'integer',
        'form_date' => 'date:Y-m-d',
        'travelDateStart' => 'date:Y-m-d',
        'travelDateEnd' => 'date:Y-m-d',
        'totalUSdrecevid' => 'float',
        'DressAllowance' => 'boolean',
        'allowance_type' => 'integer',
        'host_receiving50' => 'boolean',
        // Optional (database/sql/international_exchange_rate_date.sql): USD rate date for the print form.
        'exchange_rate_date' => 'date:Y-m-d',
    ];

    protected static function booted(): void
    {
        // Legacy behaviour: createddate is the database server time.
        static::creating(function (self $row) {
            $row->createddate ??= DB::raw('GETDATE()');
        });

        // BS copies of the travel dates, always derived from the AD dates on save (the form also
        // sends them; NepaliDate gives the same result as the Nepali date picker library).
        static::saving(function (self $row) {
            $row->travelDateStartBS = NepaliDate::adToBs($row->travelDateStart?->format('Y-m-d')) ?? $row->travelDateStartBS;
            $row->travelDateEndBS = NepaliDate::adToBs($row->travelDateEnd?->format('Y-m-d')) ?? $row->travelDateEndBS;
        });
    }

    // ── Relationships ───────────────────────────────────────────────────────

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmpPersonalCode', 'EmpPersonalCode');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'Country_id', 'Country_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'City_id', 'City_id');
    }

    public function tadaLevel(): BelongsTo
    {
        return $this->belongsTo(TadaDefinerLevel::class, 'TadaDefinerMasterBylevel_id', 'TadaDefinerMasterBylevel_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(TadaVerifier::class, 'tadaverifier_id', 'tadaverifier_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_master_id', 'fiscal_year_master_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createdBy', 'user_id');
    }

    // ── Accessors ───────────────────────────────────────────────────────────

    /** Trip length with the half-day rule ((days between + 1) - 0.5); null when dates are missing. */
    protected function days(): Attribute
    {
        return Attribute::get(fn () => $this->travelDateStart && $this->travelDateEnd
            ? static::daysBetween($this->travelDateStart, $this->travelDateEnd)
            : null);
    }

    /**
     * Daily USD rate of the employee's level for this row's allowance type (33% extra / 50%); for
     * Type c the rate of the days NOT sponsored. Null without a level.
     */
    protected function dailyRate(): Attribute
    {
        return Attribute::get(function () {
            $rate = $this->tadaLevel?->tadaInUSD;
            if ($rate === null) {
                return null;
            }

            $type = static::listTypeFor((int) ($this->allowance_type ?? self::TYPE_GENERAL), (bool) $this->host_receiving50);

            return static::dailyRateFor((float) $rate, (int) $this->country?->extra33percent_country === 1, $type);
        });
    }

    /** Type c: the ticked (host / sponsor covered) AD dates, sorted. */
    protected function sponsoredDateList(): Attribute
    {
        return Attribute::get(fn () => static::parseSponsoredDates($this->sponsored_dates));
    }

    /**
     * Daily-allowance lines for the print form: one line (rate x days) for Type a / b; for Type c a
     * line for the normal days and one for the sponsored days at USD 25 per day. Empty
     * without a level or dates.
     *
     * @return array<int, array{rate: float, days: float, usd: float, sponsored: bool}>
     */
    public function allowanceLines(): array
    {
        $level = $this->tadaLevel?->tadaInUSD;
        if ($level === null || ! $this->travelDateStart || ! $this->travelDateEnd) {
            return [];
        }

        $rate = (float) $this->daily_rate;
        if ((int) $this->allowance_type !== self::TYPE_SPONSORED) {
            return [['rate' => $rate, 'days' => (float) $this->days, 'usd' => round($rate * $this->days, 6), 'sponsored' => false]];
        }

        [$normal, $sponsored] = static::sponsoredSplit($this->travelDateStart, $this->travelDateEnd, $this->sponsored_date_list);
        $lines = [];
        if ($normal > 0) {
            $lines[] = ['rate' => $rate, 'days' => $normal, 'usd' => round($rate * $normal, 6), 'sponsored' => false];
        }
        if ($sponsored > 0) {
            $lines[] = ['rate' => self::SPONSORED_USD_PER_DAY, 'days' => $sponsored, 'usd' => round(self::SPONSORED_USD_PER_DAY * $sponsored, 6), 'sponsored' => true];
        }

        return $lines;
    }

    /** Label of the allowance type ("General & 33%", "50% Receiving Country", ...). */
    protected function allowanceTypeLabel(): Attribute
    {
        return Attribute::get(fn () => self::TYPE_LABELS[(int) ($this->allowance_type ?? self::TYPE_GENERAL)] ?? self::TYPE_LABELS[self::TYPE_GENERAL]);
    }

    /** Days x daily rate (incl. the 33% extra); Type c adds up its normal and sponsored days. Null when unknown. */
    protected function usdAmount(): Attribute
    {
        return Attribute::get(function () {
            if ($this->days === null || $this->daily_rate === null) {
                return null;
            }
            if ((int) $this->allowance_type === self::TYPE_SPONSORED) {
                return round(array_sum(array_column($this->allowanceLines(), 'usd')), 6);
            }

            return round($this->days * $this->daily_rate, 6);
        });
    }

    /** Amount shown on reports: the stored figure, else the computed one, else 0. */
    protected function usdTotal(): Attribute
    {
        return Attribute::get(fn () => (float) ($this->totalUSdrecevid ?? $this->usd_amount ?? 0));
    }

    /** Dress allowance in NPR (10,000 for level ids 5 and 11, otherwise 8,000; 0 when not granted). */
    protected function dressAmount(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->DressAllowance) {
                return 0;
            }

            return in_array((int) $this->employee?->LevelName_id, [5, 11], true) ? 10000 : 8000;
        });
    }

    /** Days elapsed since the trip started (history page); null without a start date. */
    protected function daysSinceTravel(): Attribute
    {
        return Attribute::get(fn () => $this->travelDateStart
            ? (int) $this->travelDateStart->startOfDay()->diffInDays(Carbon::today())
            : null);
    }

    /** Employee row of the add/edit forms' JavaScript. */
    public function toFormEmployee(): array
    {
        return [
            'code' => $this->EmpPersonalCode,
            'name' => $this->employee?->EmpName,
            'level' => $this->tadaLevel?->TadaDefinerMasterBylevel_name ?: 'No TADA Level',
            'usd' => $this->tadaLevel?->tadaInUSD ?: 0,
            'tadaId' => $this->TadaDefinerMasterBylevel_id,
            'dressAllowance' => (bool) $this->DressAllowance,
        ];
    }

    // ── Domain rules ────────────────────────────────────────────────────────

    /** Half-day rule: (days between + 1) - 0.5. */
    public static function daysBetween($start, $end): float
    {
        $days = abs((int) Carbon::parse($start)->startOfDay()->diffInDays(Carbon::parse($end)->startOfDay()));

        return $days + 1 - 0.5;
    }

    /**
     * Daily rate for an allowance type (rounded to hide float noise): 50% Receiving Country = half the
     * level rate with no 33% extra; otherwise the level rate, +33% in an extra-33% country.
     */
    public static function dailyRateFor(float $usdPerDay, bool $extra33, int $type = self::TYPE_GENERAL): float
    {
        if ($type === self::TYPE_HALF) {
            return round($usdPerDay * 0.5, 6);
        }

        return $extra33 ? round($usdPerDay + ($usdPerDay * 0.33), 6) : $usdPerDay;
    }

    /**
     * Value stored in totalUSdrecevid: days x level rate, WITHOUT the 33% extra (legacy behaviour);
     * for a 50% Receiving Country, days x half the level rate.
     */
    public static function storedUsd(float $days, $usdPerDay, int $type = self::TYPE_GENERAL): float
    {
        return $days * (float) $usdPerDay * ($type === self::TYPE_HALF ? 0.5 : 1);
    }

    /**
     * Day weights of a trip: every date counts 1, the last date 0.5 (a one-date trip is 0.5), so the
     * weights add up to daysBetween().
     *
     * @return array<string, float>  AD date (Y-m-d) => weight
     */
    public static function dayWeights($start, $end): array
    {
        $from = Carbon::parse($start)->startOfDay();
        $to = Carbon::parse($end)->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $weights = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $weights[$d->toDateString()] = 1.0;
        }
        $weights[$to->toDateString()] = 0.5;

        return $weights;
    }

    /** "2026-12-01,2026-12-02" (or an array) -> sorted unique list of valid Y-m-d dates. */
    public static function parseSponsoredDates($value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);
        $dates = array_values(array_unique(array_filter(array_map('trim', $items), fn ($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d))));
        sort($dates);

        return $dates;
    }

    /**
     * Type c: [normal days, sponsored days] with the day weights; sponsored dates outside the trip are ignored.
     *
     * @return array{0: float, 1: float}
     */
    public static function sponsoredSplit($start, $end, array $sponsoredDates): array
    {
        $ticked = array_flip(static::parseSponsoredDates($sponsoredDates));
        $normal = 0.0;
        $sponsored = 0.0;
        foreach (static::dayWeights($start, $end) as $date => $weight) {
            isset($ticked[$date]) ? $sponsored += $weight : $normal += $weight;
        }

        return [$normal, $sponsored];
    }

    /**
     * Type c amount stored in totalUSdrecevid: normal days at the normal rate (level rate, +33% in an
     * extra-33% country; 50% of the level rate when the host is a 50% receiving country) plus
     * sponsored days at a flat USD 25 per day (12.50 for the half last date).
     */
    public static function sponsoredUsd($usdPerDay, $start, $end, array $sponsoredDates, bool $host50, bool $extra33): float
    {
        [$normal, $sponsored] = static::sponsoredSplit($start, $end, $sponsoredDates);
        $normalRate = static::dailyRateFor((float) $usdPerDay, $extra33, $host50 ? self::TYPE_HALF : self::TYPE_GENERAL);

        return round($normal * $normalRate + $sponsored * self::SPONSORED_USD_PER_DAY, 6);
    }

    /**
     * Allowance columns of a batch row and the amount rule for its employees (create / update):
     * ['fields' => allowance_type / host_receiving50 / sponsored_dates, 'usd' => fn(level USD per day)].
     *
     * @return array{fields: array<string, mixed>, usd: \Closure(mixed): float}
     */
    public static function allowanceSetup(int $type, bool $host50, array $sponsoredDates, $start, $end, int $countryId): array
    {
        $isSponsored = $type === self::TYPE_SPONSORED;
        $host50 = $isSponsored && $host50;
        // Only dates inside the trip are kept.
        $sponsored = $isSponsored
            ? array_values(array_intersect(static::parseSponsoredDates($sponsoredDates), array_keys(static::dayWeights($start, $end))))
            : [];
        $days = static::daysBetween($start, $end);
        $extra33 = $isSponsored && (int) Country::query()->whereKey($countryId)->value('extra33percent_country') === 1;

        return [
            'fields' => [
                'allowance_type' => $type,
                'host_receiving50' => $host50,
                'sponsored_dates' => $sponsored ? implode(',', $sponsored) : null,
            ],
            'usd' => fn ($usdPerDay): float => $isSponsored
                ? static::sponsoredUsd($usdPerDay, $start, $end, $sponsored, $host50, $extra33)
                : static::storedUsd($days, $usdPerDay, $type),
        ];
    }

    /** Next batch id from dbo.fn_GenerateBatchId(), falling back to MAX(Batch_id) + 1. */
    public static function nextBatchId(): string
    {
        try {
            return DB::selectOne('SELECT dbo.fn_GenerateBatchId() AS Batch_id')->Batch_id;
        } catch (\Throwable $e) {
            try {
                $maxBatch = static::query()->max('Batch_id');
            } catch (\Throwable $e2) {
                return 'BATCH001';
            }
            if (empty($maxBatch)) {
                return 'BATCH001';
            }

            return 'BATCH'.str_pad((int) substr($maxBatch, 5) + 1, 3, '0', STR_PAD_LEFT);
        }
    }

    /** Next chalani number inside a fiscal year (1 when unknown). */
    public static function nextChalaniNumber($fiscalYearId): int
    {
        if (empty($fiscalYearId)) {
            return 1;
        }
        try {
            return (int) static::query()->where('fiscal_year_master_id', $fiscalYearId)->max('Chalani_id') + 1;
        } catch (\Throwable $e) {
            report($e);

            return 1;
        }
    }

    /** "Chalani #: 5" or "Chalani #: 5 - 8". */
    public static function chalaniRange(?int $first, ?int $last): string
    {
        return $first == $last ? "Chalani #: {$first}" : "Chalani #: {$first} - {$last}";
    }

    /** USD -> NPR rate whose conversion date equals this row's form date. */
    /** Date of the USD rate used: the exchange-rate date when set, else the form date. */
    protected function rateDate(): Attribute
    {
        return Attribute::get(fn () => $this->exchange_rate_date ?? $this->form_date);
    }

    public function usdRate(): ?UsdForex
    {
        return $this->rate_date ? UsdForex::query()->whereDate('conversion_date', $this->rate_date)->first() : null;
    }

    // ── Scopes ──────────────────────────────────────────────────────────────

    public function scopeBatch(Builder $query, string $batchId): void
    {
        $query->where('Batch_id', $batchId);
    }

    /** Paged batch listing order: newest first. */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('createddate')->orderByDesc('Batch_id');
    }

    /** Report filters; semantics identical to the legacy WHERE builder (PHP empty() rules). */
    public function scopeFilter(Builder $query, array $f): void
    {
        $has = fn ($v) => $v !== null && $v !== '' && $v !== '0';

        $query
            ->when($has($f['fy']), fn ($q) => $q->where('fiscal_year_master_id', $f['fy']))
            ->when($has($f['emp']), fn ($q) => $q->where('EmpPersonalCode', $f['emp']))
            ->when($has($f['country']), fn ($q) => $q->where('Country_id', $f['country']))
            ->when($has($f['city']), fn ($q) => $q->where('City_id', $f['city']))
            ->when($has($f['designation']), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('Designation', $f['designation'])))
            ->when($has($f['batch']), fn ($q) => $q->where('Batch_id', $f['batch']))
            ->when($f['dress'] !== '', fn ($q) => $q->where('DressAllowance', (int) $f['dress']))
            ->when($f['extra33'] === '1', fn ($q) => $q->whereHas('country', fn ($c) => $c->where('extra33percent_country', 1)))
            ->when($f['extra33'] === '0', fn ($q) => $q->whereDoesntHave('country', fn ($c) => $c->where('extra33percent_country', 1)))
            ->when($has($f['date_from']), fn ($q) => $q->where('travelDateStartBS', '>=', $f['date_from']))
            ->when($has($f['date_to']), fn ($q) => $q->where('travelDateEndBS', '<=', $f['date_to']));
    }

    /**
     * History page: every employee with their latest trip(s) (those starting on the employee's
     * newest travelDateStart), optionally searched by code, name, country or batch (bound, never
     * interpolated). Employees without trips yield a blank row. Rows are unsaved InternationalTada
     * models with `employee` (and `country`) loaded.
     *
     * @return \Illuminate\Support\Collection<int, static>
     */
    public static function latestVisits(string $search = ''): \Illuminate\Support\Collection
    {
        $like = '%'.$search.'%';

        return Employee::query()
            ->with('latestInternationalTrips.country')
            ->where(fn ($q) => $q
                ->where('EmpPersonalCode', 'like', $like)
                ->orWhere('EmpName', 'like', $like)
                ->orWhereHas('latestInternationalTrips', fn ($t) => $t
                    ->where('Batch_id', 'like', $like)
                    ->orWhereHas('country', fn ($c) => $c->where('Country_name', 'like', $like))))
            ->orderBy('EmpPersonalCode')
            ->get()
            ->flatMap(fn (Employee $e) => ($e->latestInternationalTrips->isEmpty() ? collect([new static]) : $e->latestInternationalTrips)
                ->each(fn (self $trip) => $trip->setRelation('employee', $e))
                ->values());
    }

    // ── Lookups for the report filter form ──────────────────────────────────

    /** @return array<string, \Illuminate\Support\Collection> */
    public static function reportFilterOptions(): array
    {
        $trips = static::query();

        return [
            'fyList' => FiscalYear::query()->orderByDesc('fy')->get(['fiscal_year_master_id', 'fy']),
            'empList' => Employee::query()->whereIn('EmpPersonalCode', (clone $trips)->select('EmpPersonalCode'))
                ->orderBy('EmpName')->get(['EmpPersonalCode', 'EmpName']),
            'countryList' => Country::query()->whereIn('Country_id', (clone $trips)->select('Country_id'))
                ->orderBy('Country_name')->get(['Country_id', 'Country_name']),
            'cityList' => City::query()->whereIn('City_id', (clone $trips)->select('City_id'))
                ->orderBy('City_name')->get(['City_id', 'City_name']),
            'desigList' => Employee::query()->whereIn('EmpPersonalCode', (clone $trips)->select('EmpPersonalCode'))
                ->whereNotNull('Designation')->distinct()->orderBy('Designation')->pluck('Designation'),
        ];
    }
}
