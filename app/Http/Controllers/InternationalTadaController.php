<?php

namespace App\Http\Controllers;

use App\Actions\International\CreateBatch;
use App\Actions\International\UpdateBatch;
use App\Http\Requests\OldInternationalTadaRequest;
use App\Http\Requests\StoreInternationalTadaRequest;
use App\Http\Requests\UpdateInternationalTadaRequest;
use App\Jobs\SendBatchMails;
use App\Models\City;
use App\Models\Country;
use App\Models\Employee;
use App\Models\FiscalYear;
use App\Models\InternationalTada;
use App\Models\TadaVerifier;
use App\Support\NepaliNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternationalTadaController extends Controller
{
    /** Paged batch listing. */
    public function index()
    {
        $records = InternationalTada::query()
            ->with(['employee', 'country', 'tadaLevel'])
            ->newestFirst()
            ->paginate(7)
            ->withQueryString();

        return view('international.index', compact('records'));
    }

    /** TADA Verifier pre-selected on the add page: the Chairman. */
    public const DEFAULT_VERIFIER_POST = 'अध्यक्ष';

    public function create()
    {
        $verifiers = TadaVerifier::query()->orderBy('tadaverifierPost')->get();

        return view('international.add', [
            // Posts are stored with stray spaces / line breaks, so match on the trimmed name.
            'defaultVerifierId' => $verifiers->first(fn ($v) => trim((string) $v->tadaverifierPost) === self::DEFAULT_VERIFIER_POST)?->tadaverifier_id,
            'nextBatch' => InternationalTada::nextBatchId(),
            'nextChalani' => InternationalTada::nextChalaniNumber(FiscalYear::current()?->getKey()),
            'allowanceTypes' => InternationalTada::TYPE_LABELS,
            'verifiers' => $verifiers,
            'employees' => $this->employeesWithTadaLevel(),
        ]);
    }

    /**
     * AJAX: countries offered for an allowance type (add page dropdown). 50% Receiving = flagged
     * ones only; General & 33% and Host / Sponsored = all.
     */
    public function countries(Request $request): JsonResponse
    {
        $type = (int) $request->validate([
            'type' => ['required', 'integer', 'in:'.implode(',', array_keys(InternationalTada::TYPE_LABELS))],
        ])['type'];

        $countries = Country::query()
            ->forAllowanceType($type)
            ->orderBy('Country_name')
            ->get(['Country_id', 'Country_name'])
            ->map(fn (Country $c) => ['Country_id' => $c->Country_id, 'Country_name' => $c->Country_name])
            ->values();

        return response()->json(['success' => true, 'data' => $countries, 'count' => $countries->count()]);
    }

    /** Inserts the batch row by row (no transaction, per-employee warnings). */
    public function store(StoreInternationalTadaRequest $request, CreateBatch $createBatch)
    {
        $fiscalYearId = FiscalYear::current()?->getKey();
        if ($fiscalYearId === null) {
            return back()->withInput()->with('error', '⚠️ Error: No active fiscal year found!');
        }

        $result = $createBatch->handle($request->validated(), (int) $fiscalYearId, (int) ($request->user()->getKey() ?? 1));
        $errors = $result['errors'];

        if ($result['inserted'] > 0) {
            $batchId = $result['batchId'];
            SendBatchMails::dispatchAfterResponse('International', $batchId);

            $message = "✅ Batch {$batchId} created successfully!\n"
                .InternationalTada::chalaniRange($result['first'], $result['last'])
                ."\nEmployees Added: {$result['inserted']}\nFiscal Year ID: {$fiscalYearId}";

            return redirect()->route('international.index')
                ->with('success', $message)
                ->with('warning', $errors ? "Warnings:\n".implode("\n", $errors) : null);
        }

        $errorMsg = '❌ Error: Could not insert any records.';
        if (! empty($errors)) {
            $errorMsg .= "\n\n".implode("\n", $errors);
        }

        return back()->withInput()->with('error', $errorMsg);
    }

    public function edit(string $batch)
    {
        $batchData = InternationalTada::query()->batch($batch)->firstOrFail();
        // Country / city list of the batch: Type c follows Type b when hosted by a 50% receiving country.
        $listType = InternationalTada::listTypeFor((int) ($batchData->allowance_type ?? InternationalTada::TYPE_GENERAL), (bool) $batchData->host_receiving50);

        return view('international.edit', [
            'batchId' => $batch,
            'batchData' => $batchData,
            'batchEmployees' => InternationalTada::query()
                ->batch($batch)
                ->with(['employee', 'tadaLevel'])
                ->orderBy('International_tada_id')
                ->get()
                ->map->toFormEmployee(),
            // Only the countries of the batch's allowance type (the type itself cannot change).
            'countries' => Country::query()
                ->forAllowanceType($listType)
                ->orderBy('Country_name')
                ->get(['Country_id', 'Country_name']),
            'cities' => City::query()
                ->where('receiving50percent_city', $listType === InternationalTada::TYPE_HALF ? 1 : 0)
                ->orderBy('City_name')
                ->get(['City_id', 'City_name', 'Country_id']),
            'allEmployees' => $this->employeesWithTadaLevel(),
        ]);
    }

    /** Validates every employee first, then replaces the batch rows inside one transaction. */
    public function update(UpdateInternationalTadaRequest $request, string $batch, UpdateBatch $updateBatch)
    {
        $batchData = InternationalTada::query()->batch($batch)->firstOrFail();

        $result = $updateBatch->handle($batchData, $request->validated(), (int) ($request->user()->getKey() ?? 1));

        if ($result['ok']) {
            return redirect()->route('international.index')
                ->with('success', $result['message'])
                ->with('warning', $result['warnings'] ? "Warnings:\n".implode("\n", $result['warnings']) : null);
        }

        return redirect()->route('international.edit', $batch)->withInput()->with('error', $result['message']);
    }

    /** Standalone printable Anusuchi-5 forms for a batch. */
    public function print(string $batch)
    {
        $employees = InternationalTada::query()
            ->batch($batch)
            ->with(['fiscalYear', 'country', 'city', 'tadaLevel', 'employee.designationByName'])
            ->orderBy('International_tada_id')
            ->get();
        abort_if($employees->isEmpty(), 404, 'No records found for this batch');

        $html = view('international.print', [
            'batchId' => $batch,
            'employees' => $employees,
            'fyText' => $employees->first()->fiscalYear?->fy ?? 'N/A',
            'usdRate' => $employees->first()->usdRate()?->amount,
        ])->render();

        // Printed order: every digit in Nepali (amounts, days, dates, rule numbers).
        return response(NepaliNumber::digitsInHtml($html));
    }

    /**
     * Fills empty travelDateStartBS / travelDateEndBS from AD -> BS pairs converted in the browser
     * by the Nepali date picker library (list-page safety net). Existing BS values are never changed.
     */
    public function syncBsDates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dates' => ['required', 'array', 'max:500'],
            'dates.*' => ['required', 'regex:'.OldInternationalTadaRequest::BS_DATE],
        ]);

        $updated = 0;
        foreach ($data['dates'] as $ad => $bs) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $ad)) {
                continue;
            }
            $updated += InternationalTada::whereNull('travelDateStartBS')->whereDate('travelDateStart', $ad)->update(['travelDateStartBS' => $bs]);
            $updated += InternationalTada::whereNull('travelDateEndBS')->whereDate('travelDateEnd', $ad)->update(['travelDateEndBS' => $bs]);
        }

        return response()->json(['updated' => $updated]);
    }

    /** Employee dropdown source (with their TADA level, matched by level name). */
    private function employeesWithTadaLevel()
    {
        return Employee::query()
            ->with('tadaLevel')
            ->orderBy('EmpName')
            ->get(['EmpPersonalCode', 'EmpName', 'LevelName']);
    }
}
