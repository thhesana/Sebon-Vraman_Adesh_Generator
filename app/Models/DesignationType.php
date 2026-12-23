<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DesignationType extends Model
{
    protected $table = 'DesignationTypeMaster';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = ['designationType', 'designationTypeInNepali', 'position_rank'];

    protected $casts = ['position_rank' => 'integer'];

    /** Rank used when a position has none (or there is no position): after every ranked one. */
    public const UNRANKED = 9999;

    /** Position Master order: rank (1 = highest; unranked last), then name. */
    public function scopeByRank(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN position_rank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('position_rank')
            ->orderBy('designationType');
    }

    /** The position's rank (position_rank, 1 = highest); UNRANKED when missing, so it sorts last. */
    public static function rankOf(?self $position): int
    {
        return $position?->position_rank ?? self::UNRANKED;
    }

    /** Employees holding this position (linked by name, as the employee forms store it). */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'Designation', 'designationType');
    }
}
