<?php

namespace App\Http\Requests;

use App\Models\InternationalTada;
use Illuminate\Foundation\Http\FormRequest;

/** Inline "Add City" on the international add page (Type a: flag 0, Type b: flag 1). */
class QuickStoreCityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'city_name' => ['required', 'string', 'max:255'],
            // The list the page shows: 1 (Type a, or Type c) / 2 (Type b, or Type c hosted by a 50% country).
            'allowance_type' => ['required', 'integer', 'in:'.InternationalTada::TYPE_GENERAL.','.InternationalTada::TYPE_HALF],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['city_name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('city_name')))]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['city_name.required' => 'Please enter the city name.'];
    }
}
