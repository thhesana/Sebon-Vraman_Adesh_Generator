@extends('layouts.app')

@section('title', 'Add International TADA Batch')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="{{ asset('calender/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet">
<link href="{{ \App\Support\Asset::v('css/international/form.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="page intl-form">
    <x-page-header title="Add International TADA Batch" subtitle="Next Batch ID: {{ $nextBatch }} · Next Chalani No.: {{ $nextChalani }}">
        <a href="{{ route('international.index') }}" class="btn btn-secondary">Back to Records</a>
    </x-page-header>

    @php($oldType = (string) old('allowance_type', ''))
    <form method="POST" action="{{ route('international.store') }}" id="tadaForm">
        @csrf

        <div class="card mb-3">
            <div class="card-header">Allowance type</div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label" for="allowanceType">Allowance Type <span class="text-danger" aria-hidden="true">*</span></label>
                        <select name="allowance_type" id="allowanceType" class="form-select" required>
                            <option value="">-- Select Allowance Type --</option>
                            @foreach ($allowanceTypes as $value => $label)
                                <option value="{{ $value }}" @selected($oldType === (string) $value)>Type {{ \App\Models\InternationalTada::allowanceTypeLetter((int) $value) }}: {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <div class="form-text" id="allowanceTypeHelp" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Type c only: host is a 50% receiving country (shown / hidden by js/international/form.js). --}}
        <div class="card mb-3 {{ $oldType === '3' ? '' : 'd-none' }}" id="hostBox">
            <div class="card-body">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="host_receiving50" value="1" id="hostReceiving50" @checked(old('host_receiving50'))>
                    <label class="form-check-label" for="hostReceiving50">
                        अनुसूची ८ (नियम ४७ बमोजिमको दैनिक भत्ता) द्रष्टव्य २
                    </label>
                    <div class="form-text">Ticked: only 50% receiving countries / cities, and the days not sponsored pay 50% of the level rate.</div>
                </div>
            </div>
        </div>

        <div id="allowanceSection" class="{{ in_array($oldType, ['1', '2', '3'], true) ? '' : 'd-none' }}">
        <div class="card mb-3">
            <div class="card-header">Batch details</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="formDate">Form Date <span class="text-danger" aria-hidden="true">*</span></label>
                        <input type="date" class="form-control" name="form_date" id="formDate" required data-bs-pair="#formDateBs" value="{{ old('form_date', now('Asia/Kathmandu')->toDateString()) }}">
                        <div class="input-group input-group-sm mt-1">
                            <span class="input-group-text">BS</span>
                            <input type="text" class="form-control bs-date-picker" id="formDateBs" value=""
                                   placeholder="YYYY-MM-DD" autocomplete="off" inputmode="numeric" aria-label="Form Date (BS)">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tadaVerifierSelect">TADA Verifier <span class="text-danger" aria-hidden="true">*</span></label>
                        <select name="tadaverifier_id" id="tadaVerifierSelect" class="form-select select2-single" required>
                            <option value="">-- Select TADA Verifier --</option>
                            @foreach ($verifiers as $verifier)
                                <option value="{{ (int) $verifier->tadaverifier_id }}" @selected((string) old('tadaverifier_id', $defaultVerifierId ?? '') === (string) $verifier->tadaverifier_id)>
                                    {{ $verifier->tadaverifierPost }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="countrySelect">Country <span class="text-danger" aria-hidden="true">*</span>
                            <span class="text-muted intl-loading" id="countryLoading">Loading...</span>
                        </label>
                        {{-- Filled by AJAX for the chosen allowance type. --}}
                        <select name="country_id" id="countrySelect" class="form-select select2-single" required disabled>
                            <option value="">-- Select Allowance Type First --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="citySelect">City <span class="text-danger" aria-hidden="true">*</span>
                            <span class="text-muted intl-loading" id="cityLoading">Loading...</span>
                        </label>
                        <select name="city_id" id="citySelect" class="form-select select2-single" required disabled>
                            <option value="">-- Select Country First --</option>
                        </select>
                        {{-- Type a / Type b: add a missing city to City Master (receiving50percent_city 0 for a, 1 for b). --}}
                        <div id="addCityBox" class="d-none mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnShowAddCity" disabled>+ Add City</button>
                            <div class="input-group input-group-sm mt-2 d-none" id="addCityForm">
                                <input type="text" class="form-control" id="newCityName" maxlength="255" placeholder="New city name" aria-label="New city name">
                                <button type="button" class="btn btn-primary" id="btnSaveCity">Add</button>
                                <button type="button" class="btn btn-outline-secondary" id="btnCancelCity">Cancel</button>
                            </div>
                            <div class="form-text" id="addCityMsg" aria-live="polite"></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="travelObjective">Travel Objective <span class="text-danger" aria-hidden="true">*</span></label>
                        <textarea name="travel_objective" id="travelObjective" class="form-control" rows="3" required placeholder="Enter the purpose of international travel...">{{ old('travel_objective') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="startDate">Travel Start Date <span class="text-danger" aria-hidden="true">*</span></label>
                        <input type="date" class="form-control" name="travelDateStart" id="startDate" required value="{{ old('travelDateStart') }}" data-bs-pair="#startDateBs">
                        <div class="input-group input-group-sm mt-1">
                            <span class="input-group-text">BS</span>
                            <input type="text" class="form-control bs-date-picker" id="startDateBs" name="travelDateStartBS" value="{{ old('travelDateStartBS') }}"
                                   placeholder="YYYY-MM-DD" autocomplete="off" inputmode="numeric" aria-label="Travel Start Date (BS)">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="endDate">Travel End Date <span class="text-danger" aria-hidden="true">*</span></label>
                        <input type="date" class="form-control" name="travelDateEnd" id="endDate" required value="{{ old('travelDateEnd') }}" data-bs-pair="#endDateBs">
                        <div class="input-group input-group-sm mt-1">
                            <span class="input-group-text">BS</span>
                            <input type="text" class="form-control bs-date-picker" id="endDateBs" name="travelDateEndBS" value="{{ old('travelDateEndBS') }}"
                                   placeholder="YYYY-MM-DD" autocomplete="off" inputmode="numeric" aria-label="Travel End Date (BS)">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('international._sponsored_days', ['visible' => $oldType === '3'])

        <x-international.employee-picker :employees="$employees" label="Employees" />

        <input type="hidden" name="employee_data" id="employeeData" value="">

        <div class="card">
            <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('international.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>Create Batch ({{ $nextBatch }} - Chalani No. {{ $nextChalani }})</button>
            </div>
        </div>
        </div>{{-- #allowanceSection --}}
    </form>
</div>
@endsection

@push('scripts')
@use('Illuminate\Support\Js')
<script>
window.APP = {{ Js::from([
    'citiesUrl' => route('countries.cities', ['country' => '__ID__']),
    'countriesUrl' => route('international.countries'),
    'cityStoreUrl' => route('countries.cities.store', ['country' => '__ID__']),
    'sponsoredDates' => array_values((array) old('sponsored_dates', [])),
    'oldCountryId' => (string) old('country_id', ''),
    'allowanceHelp' => [
        '1' => 'Level rate per day; +33% in countries marked "Extra 33%". All countries are listed; only cities not marked 50% receiving.',
        '2' => '50% of the level rate per day, no 33% extra. Only countries and cities marked 50% receiving are listed.',
        '3' => '',
    ],
    'oldCityId' => (string) old('city_id', ''),
    'oldEmployeeData' => (string) old('employee_data', ''),
    'initialEmployees' => [],
    'cityPlaceholder' => 'Select country first',
    'emptyText' => 'No employees added yet. Select from the dropdown above.',
    'submittingText' => 'Creating Batch...',
    'loadCitiesOnInit' => true,
]) }};
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('calender/nepali.datepicker.v5.0.6.min.js') }}"></script>
<script src="{{ \App\Support\Asset::v('js/international/form.js') }}"></script>
<script src="{{ \App\Support\Asset::v('js/international/bs-dates.js') }}"></script>
@endpush
