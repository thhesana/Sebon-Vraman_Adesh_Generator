<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignationTypeController;
use App\Http\Controllers\DistrictController;
use App\Http\Controllers\DomesticTadaController;
use App\Http\Controllers\DomesticTadaReportController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FiscalYearController;
use App\Http\Controllers\InternationalTadaController;
use App\Http\Controllers\InternationalTadaReportController;
use App\Http\Controllers\LevelMasterController;
use App\Http\Controllers\OldInternationalTadaController;
use App\Http\Controllers\MailConfigurationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UsdRateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Old *.php URLs from the pre-Laravel application are redirected to the
| routes below by routes/legacy.php, so existing links keep working.
|
*/

Route::get('/', fn () => redirect()->route('login'));

// ---- Authentication ------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Reachable without a session login: users whose password is still plain text land here.
Route::get('/change-password', [ChangePasswordController::class, 'edit'])->name('password.change');
Route::put('/change-password', [ChangePasswordController::class, 'update'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---- Application ---------------------------------------------------------
Route::middleware('auth')->group(function () {
    // Login users: read-only list for everyone (super admins never listed) …
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    // … adding them: super admins only (Users.IsSuperadmin = 1)
    Route::middleware('can:superadmin')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        // Mail sending configuration (dbo.MailConfiguration)
        Route::get('/configuration', [MailConfigurationController::class, 'edit'])->name('configuration.edit');
        Route::put('/configuration', [MailConfigurationController::class, 'update'])->name('configuration.update');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // USD rate
    Route::get('/usd-rates', [UsdRateController::class, 'index'])->name('usd.rates');
    Route::match(['get', 'post'], '/usd-converter', [UsdRateController::class, 'converter'])->name('usd.converter');

    // Master data
    Route::get('/levels', [LevelMasterController::class, 'index'])->name('levels.index');

    Route::resource('countries', CountryController::class)->only(['index', 'edit', 'update']);
    Route::get('/countries/{country}/cities', [CityController::class, 'byCountry'])->name('countries.cities');
    Route::post('/countries/{country}/cities', [CityController::class, 'storeForCountry'])->name('countries.cities.store');

    Route::resource('cities', CityController::class)->except(['show', 'destroy']);
    Route::resource('districts', DistrictController::class)->only(['index', 'create', 'store']);
    Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
    Route::resource('positions', DesignationTypeController::class)->except(['show', 'destroy']);
    Route::post('/fiscal-years/bs-dates', [FiscalYearController::class, 'syncBsDates'])->name('fiscal_years.bs_dates');
    Route::resource('fiscal-years', FiscalYearController::class)
        ->except(['show', 'destroy'])
        ->names('fiscal_years')
        ->parameters(['fiscal-years' => 'fiscal_year']);

    // Domestic TADA (a "batch" is identified by its DBATCH### id)
    Route::get('/domestic-tada/report', [DomesticTadaReportController::class, 'index'])->name('domestic.report');
    Route::get('/domestic-tada/{batch}/print', [DomesticTadaController::class, 'print'])->name('domestic.print');
    Route::resource('domestic-tada', DomesticTadaController::class)
        ->except(['show', 'destroy'])
        ->names('domestic')
        ->parameters(['domestic-tada' => 'batch']);

    // International TADA
    Route::get('/international-tada/history', [InternationalTadaReportController::class, 'history'])->name('international.history');
    Route::get('/international-tada/report', [InternationalTadaReportController::class, 'report'])->name('international.report');
    Route::get('/international-tada/summary', [InternationalTadaReportController::class, 'summary'])->name('international.summary');
    Route::get('/international-tada/{batch}/print', [InternationalTadaController::class, 'print'])->name('international.print');
    Route::get('/international-tada/countries', [InternationalTadaController::class, 'countries'])->name('international.countries');
    Route::post('/international-tada/bs-dates', [InternationalTadaController::class, 'syncBsDates'])->name('international.bs_dates');
    Route::resource('international-tada', InternationalTadaController::class)
        ->except(['show', 'destroy'])
        ->names('international')
        ->parameters(['international-tada' => 'batch']);

    // Old (pre-system) international travel orders, entered by hand: one record per employee order
    Route::get('/old-international-tada/{record}/print', [OldInternationalTadaController::class, 'print'])->name('old_international.print');
    Route::resource('old-international-tada', OldInternationalTadaController::class)
        ->except(['show', 'destroy'])
        ->names('old_international')
        ->parameters(['old-international-tada' => 'record']);
});

require __DIR__.'/legacy.php';
