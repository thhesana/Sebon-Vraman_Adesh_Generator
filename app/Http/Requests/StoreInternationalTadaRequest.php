<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksAllowanceCountry;
use App\Models\InternationalTada;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInternationalTadaRequest extends FormRequest
{
    use ChecksAllowanceCountry;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'allowance_type' => ['required', 'integer', Rule::in(InternationalTada::SAVABLE_TYPES)],
            // Type c only: host is a 50% receiving country, and the dates covered by the host / sponsor.
            'host_receiving50' => ['nullable', 'boolean'],
            'sponsored_dates' => ['nullable', 'array', 'max:400'],
            'sponsored_dates.*' => ['date_format:Y-m-d'],
            'form_date' => ['required', 'date'],
            'country_id' => ['required', 'integer'],
            'city_id' => ['required', 'integer'],
            'travel_objective' => ['required', 'string'],
            'travelDateStart' => ['required', 'date'],
            'travelDateEnd' => ['required', 'date', 'after_or_equal:travelDateStart'],
            // BS equivalents filled in the browser by the Nepali date picker library (optional: the list page backfills).
            'travelDateStartBS' => ['nullable', 'regex:'.OldInternationalTadaRequest::BS_DATE],
            'travelDateEndBS' => ['nullable', 'regex:'.OldInternationalTadaRequest::BS_DATE],
            'employee_data' => ['required', 'string'],
            'tadaverifier_id' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'employee_data.required' => 'Please add at least one employee!',
            'tadaverifier_id.required' => 'Please select a TADA Verifier!',
            'tadaverifier_id.min' => 'Please select a TADA Verifier!',
            'tadaverifier_id.integer' => 'Please select a TADA Verifier!',
            'travelDateEnd.after_or_equal' => 'End date cannot be before start date!',
            'allowance_type.required' => 'Please select the allowance type!',
            'allowance_type.in' => 'This allowance type is not available yet.',
        ];
    }

    protected function allowanceType(): int
    {
        return (int) $this->input('allowance_type');
    }

    protected function hostReceiving50(): bool
    {
        return $this->boolean('host_receiving50');
    }
}
