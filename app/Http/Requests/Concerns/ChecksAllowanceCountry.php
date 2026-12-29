<?php

namespace App\Http\Requests\Concerns;

use App\Models\City;
use App\Models\Country;
use App\Models\InternationalTada;
use Illuminate\Validation\Validator;

/**
 * Rejects a country that the allowance type does not offer (e.g. a 50% receiving country under General & 33%),
 * a city outside the chosen country, and a city whose 50% flag does not match the type
 * (Type a: receiving50percent_city = 0, Type b: = 1). Type c uses the Type b lists when the host is a
 * 50% receiving country, otherwise the Type a lists.
 */
trait ChecksAllowanceCountry
{
    abstract protected function allowanceType(): int;

    abstract protected function hostReceiving50(): bool;

    /** The country / city list the batch uses (Type c follows a or b). */
    protected function listType(): int
    {
        return InternationalTada::listTypeFor($this->allowanceType(), $this->hostReceiving50());
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->checkSponsoredDates($validator);
            if ($validator->errors()->hasAny(['allowance_type', 'country_id'])) {
                return;
            }
            $allowed = Country::query()
                ->forAllowanceType($this->listType())
                ->whereKey((int) $this->input('country_id'))
                ->exists();
            if (! $allowed) {
                $validator->errors()->add('country_id', 'The selected country is not available for this allowance type.');

                return;
            }
            if ($validator->errors()->has('city_id')) {
                return;
            }
            $cityOk = City::query()
                ->whereKey((int) $this->input('city_id'))
                ->where('Country_id', (int) $this->input('country_id'))
                ->when($this->listType() === InternationalTada::TYPE_HALF, fn ($q) => $q->where('receiving50percent_city', 1))
                ->when($this->listType() === InternationalTada::TYPE_GENERAL, fn ($q) => $q->where('receiving50percent_city', 0))
                ->exists();
            if (! $cityOk) {
                $validator->errors()->add('city_id', match ($this->listType()) {
                    InternationalTada::TYPE_HALF => 'Please select a city marked 50% receiving in the selected country.',
                    InternationalTada::TYPE_GENERAL => 'Please select a city of the selected country that is not marked 50% receiving.',
                    default => 'The selected city does not belong to the selected country.',
                });
            }
        }];
    }

    /** Type c: every ticked date must fall inside the trip. */
    private function checkSponsoredDates(Validator $validator): void
    {
        $dates = (array) $this->input('sponsored_dates', []);
        if ($dates === [] || $validator->errors()->hasAny(['travelDateStart', 'travelDateEnd', 'sponsored_dates', 'sponsored_dates.*'])) {
            return;
        }
        $trip = InternationalTada::dayWeights($this->input('travelDateStart'), $this->input('travelDateEnd'));
        foreach ($dates as $date) {
            if (! isset($trip[$date])) {
                $validator->errors()->add('sponsored_dates', "Sponsored date {$date} is outside the travel dates.");

                return;
            }
        }
    }
}
