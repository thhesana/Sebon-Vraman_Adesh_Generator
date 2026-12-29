<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $table = 'CountryMaster';

    protected $primaryKey = 'Country_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'extra33percent_country' => 'integer',
        // 50% receiving country (database/sql/country_receiving50percent.sql), 0 by default.
        'receiving50percent_country' => 'integer',
    ];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'Country_id', 'Country_id');
    }

    /**
     * Countries offered for an international allowance type: 50% Receiving = only countries flagged
     * 50% receiving; General & 33% and Host / Sponsored = all countries.
     */
    public function scopeForAllowanceType(Builder $query, int $type): void
    {
        if ($type === InternationalTada::TYPE_HALF) {
            $query->where('receiving50percent_country', 1);
        }
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term !== null && $term !== '' && $term !== '0') {
            $query->where('Country_name', 'like', '%'.$term.'%');
        }
    }
}
