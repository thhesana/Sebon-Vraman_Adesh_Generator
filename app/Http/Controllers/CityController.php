<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickStoreCityRequest;
use App\Http\Requests\StoreCityRequest;
use App\Http\Requests\UpdateCityRequest;
use App\Models\City;
use App\Models\Country;
use App\Models\InternationalTada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $cities = City::query()
            ->with('country')
            ->search($search)
            ->orderBy('Country_id')
            ->orderBy('City_id')
            ->paginate(5)
            ->withQueryString();

        return view('city.index', compact('cities', 'search'));
    }

    public function create()
    {
        return view('city.create', ['countries' => Country::orderBy('Country_name')->get()]);
    }

    /**
     * AJAX "Add City" on the international add page. Type a (General & 33%): any country, new city saved
     * with receiving50percent_city = 0. Type b (50% Receiving Country): only a country marked 50%
     * receiving, new city saved with receiving50percent_city = 1. A city of the same name in that country
     * is not added twice: type b marks it 50% receiving; type a returns it when it is not flagged and
     * refuses it when it is (type a lists only unflagged cities).
     */
    public function storeForCountry(QuickStoreCityRequest $request, Country $country): JsonResponse
    {
        $half = (int) $request->validated('allowance_type') === InternationalTada::TYPE_HALF;

        if ($half && (int) $country->receiving50percent_country !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'For Type b, cities can be added only to a country marked 50% receiving.',
            ], 422);
        }

        $name = $request->validated('city_name');
        $city = $country->cities()->where('City_name', $name)->first();
        $created = $city === null;
        $flagged = false;

        if ($created) {
            $city = City::create([
                'City_name' => $name,
                'Country_id' => $country->Country_id,
                'receiving50percent_city' => $half ? 1 : 0,
                'createddate' => now('Asia/Kathmandu')->format('Y-m-d H:i:s'),
            ]);
        } elseif ($half && (int) $city->receiving50percent_city !== 1) {
            $city->update(['receiving50percent_city' => 1]);
            $flagged = true;
        } elseif (! $half && (int) $city->receiving50percent_city === 1) {
            // Type a lists only cities NOT flagged 50% receiving: this one cannot be used there.
            return response()->json([
                'success' => false,
                'message' => "City \"{$city->City_name}\" already exists and is marked 50% receiving; use Type b for it.",
            ], 422);
        }

        return response()->json([
            'success' => true,
            'created' => $created,
            'message' => match (true) {
                $created => "City \"{$city->City_name}\" added.",
                $flagged => "City \"{$city->City_name}\" already exists; it is now marked 50% receiving.",
                default => "City \"{$city->City_name}\" already exists.",
            },
            'data' => [
                'City_id' => $city->City_id,
                'City_name' => $city->City_name,
                'receiving50' => (int) $city->receiving50percent_city === 1,
            ],
        ], $created ? 201 : 200);
    }

    public function store(StoreCityRequest $request)
    {
        City::create([
            'City_name' => $request->validated('city_name'),
            'Country_id' => $request->validated('country_id'),
            'receiving50percent_city' => (int) $request->validated('receiving50percent_city'),
            'createddate' => now()->format('Y-m-d H:i:s'),
        ]);

        return redirect()->route('cities.index')->with('success', 'City Added Successfully');
    }

    public function edit(City $city)
    {
        return view('city.edit', [
            'city' => $city,
            'countries' => Country::orderBy('Country_name')->get(),
        ]);
    }

    public function update(UpdateCityRequest $request, City $city)
    {
        $city->update([
            'City_name' => $request->validated('city_name'),
            'Country_id' => $request->validated('country_id'),
            'receiving50percent_city' => (int) $request->validated('receiving50percent_city'),
        ]);

        return redirect()->route('cities.index')->with('success', 'City Updated Successfully');
    }

    /** JSON endpoint used by the international add/edit pages. */
    public function byCountry(Country $country)
    {
        // receiving50 lets the add/edit page keep only 50% receiving cities for the 50% Receiving Country type.
        $cities = $country->cities()
            ->orderBy('City_name')
            ->get(['City_id', 'City_name', 'receiving50percent_city'])
            ->map(fn (City $c) => [
                'City_id' => $c->City_id,
                'City_name' => $c->City_name,
                'receiving50' => (int) $c->receiving50percent_city === 1,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $cities,
            'count' => $cities->count(),
        ]);
    }
}
