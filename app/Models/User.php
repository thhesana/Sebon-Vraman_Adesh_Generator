<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Schema;

/**
 * Maps the legacy `Users` table onto Laravel's authentication system.
 * The password lives in `password_hash`; the table has no remember_token column.
 */
class User extends Model implements Authenticatable, AuthorizableContract
{
    // can() / cannot() for gates such as 'superadmin' (AppServiceProvider).
    use Authorizable;

    protected $table = 'Users';

    protected $primaryKey = 'user_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password_hash'];

    /** IsSuperadmin: BIT NOT NULL DEFAULT 0 (database/sql/users_is_superadmin.sql). */
    protected $casts = ['IsSuperadmin' => 'boolean'];

    public function isSuperadmin(): bool
    {
        return (bool) $this->IsSuperadmin;
    }

    /** null = not checked yet in this request. */
    private static ?bool $hasSuperadminColumn = null;

    /** Whether Users.IsSuperadmin exists yet (database/sql/users_is_superadmin.sql may not have been run). */
    public static function hasSuperadminColumn(): bool
    {
        return self::$hasSuperadminColumn ??= Schema::hasColumn('Users', 'IsSuperadmin');
    }

    /**
     * Whether $password is the stored value itself because it was never hashed (legacy plain-text password).
     * Never true for a real hash, so a leaked hash cannot be typed in as the password.
     */
    public function hasPlainTextPassword(string $password): bool
    {
        $stored = (string) $this->password_hash;

        return password_get_info($stored)['algo'] === null && hash_equals($stored, $password);
    }

    public function getAuthIdentifierName(): string
    {
        return 'user_id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->user_id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // No remember_token column in the legacy Users table.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
