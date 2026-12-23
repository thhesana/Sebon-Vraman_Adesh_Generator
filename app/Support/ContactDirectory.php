<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The staff contact directory (the /contact/ app's view, config('services.contact_rank.table')) whose
 * emp_rank is the office seniority used to order employees. It lives in another database on the same
 * SQL Server, so it may be missing or unreadable on some servers: table() checks that once per request
 * and returns null in that case, so callers simply skip seniority instead of failing.
 */
class ContactDirectory
{
    /** null = not checked yet in this request. */
    private static ?bool $readable = null;

    /** @var array<string, float>|null */
    private static ?array $seniority = null;

    /** The configured directory table when it can be read, otherwise null. */
    public static function table(): ?string
    {
        $table = config('services.contact_rank.table');
        if (! $table) {
            return null;
        }

        if (self::$readable === null) {
            try {
                DB::select("SELECT TOP 0 Emp_code, emp_rank FROM {$table}");
                self::$readable = true;
            } catch (Throwable $e) {
                Log::warning("Contact directory {$table} is not readable; ordering without office seniority: ".$e->getMessage());
                self::$readable = false;
            }
        }

        return self::$readable ? $table : null;
    }

    /**
     * Office seniority by employee code (emp_rank, lower = more senior); empty when the directory is unavailable.
     *
     * @return array<string, float>
     */
    public static function seniority(): array
    {
        if (self::$seniority !== null) {
            return self::$seniority;
        }

        $table = self::table();
        if (! $table) {
            return self::$seniority = [];
        }

        try {
            return self::$seniority = collect(DB::select("SELECT Emp_code, TRY_CAST(emp_rank AS DECIMAL(18, 2)) AS emp_rank FROM {$table}"))
                ->filter(fn (object $r) => $r->emp_rank !== null)
                ->mapWithKeys(fn (object $r) => [$r->Emp_code => (float) $r->emp_rank])
                ->all();
        } catch (Throwable $e) {
            report($e);

            return self::$seniority = [];
        }
    }

    /** Forget the per-request check (tests, long-running workers). */
    public static function reset(): void
    {
        self::$readable = null;
        self::$seniority = null;
    }
}
