<?php

use App\Http\Controllers\Api\SipegController;
use Illuminate\Support\Facades\Route;

// SIPEG API Routes
Route::prefix('sipeg')->middleware(['auth:sanctum'])->group(function () {
  Route::get('/organizations', [SipegController::class, 'getOrganizations']);
  Route::get('/search', [SipegController::class, 'searchEmployees']);
  Route::get('/employee/nip', [SipegController::class, 'getEmployeeByNip']);
  Route::get('/employee/person', [SipegController::class, 'getEmployeeByPersonId']);
  Route::get('/organization/{kode_org}', [SipegController::class, 'getOrganizationByCode']);
});

Route::prefix('pegawai')->group(function () {
  Route::get('{nip}', [SipegController::class, 'getPegawaiByNip']);
  Route::get('session/data', [SipegController::class, 'getPegawaiFromSession']);
});
