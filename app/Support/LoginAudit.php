<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes one row per login event to dbo.LoginAudit (database/sql/login_audit.sql). The table is
 * kept in the database only: there is no screen for it. A failure to write the audit row is
 * reported but never blocks the login or logout itself.
 */
class LoginAudit
{
    public const SUCCESS = 'login_success';
    public const FAILED = 'login_failed';
    public const PASSWORD_CHANGE_REQUIRED = 'password_change_required';
    public const PASSWORD_CHANGED = 'password_changed';
    public const LOGOUT = 'logout';

    public static function record(Request $request, string $event, ?string $username, ?int $userId = null, ?string $reason = null): void
    {
        try {
            DB::table('LoginAudit')->insert([
                'user_id' => $userId,
                'username' => Str::limit((string) $username, 50, ''),
                'event' => $event,
                'reason' => $reason !== null ? Str::limit($reason, 200, '') : null,
                'ip_address' => Str::limit((string) $request->ip(), 45, ''),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'created_at' => DB::raw('GETDATE()'),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
