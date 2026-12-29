<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksAllowanceCountry;
use App\Models\InternationalTada;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInternationalTadaRequest extends FormRequest
{
    use ChecksAllowanceCountry;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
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
            // Optional: USD rate of this date on the print form instead of the form date's.
            'exchange_rate_date' => ['nullable', 'date'],
            // Type c only: the dates covered by the host / sponsor (type and host flag stay as created).
            'sponsored_dates' => ['nullable', 'array', 'max:400'],
            'sponsored_dates.*' => ['date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'employee_data.required' => 'Please add at least one employee!',
            'travelDateEnd.after_or_equal' => 'End date cannot be before start date!',
        ];
    }

    /** A batch keeps the allowance type (and Type c host flag) it was created with. */
    protected function allowanceType(): int
    {
        return (int) ($this->batchHeader()?->allowance_type ?? InternationalTada::TYPE_GENERAL);
    }

    protected function hostReceiving50(): bool
    {
        return (bool) $this->batchHeader()?->host_receiving50;
    }

    private ?InternationalTada $header = null;

    private function batchHeader(): ?InternationalTada
    {
        return $this->header ??= InternationalTada::query()->batch((string) $this->route('batch'))->first(['allowance_type', 'host_receiving50']);
    }
}
