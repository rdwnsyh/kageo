<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SipegController;

// SIPEG API Routes
Route::prefix('sipeg')->middleware(['auth:sanctum'])->group(function () {
  Route::get('/organizations', [SipegController::class, 'getOrganizations']);
  Route::get('/search', [SipegController::class, 'searchEmployees']);
  Route::get('/employee/nip', [SipegController::class, 'getEmployeeByNip']);
  Route::get('/employee/person', [SipegController::class, 'getEmployeeByPersonId']);
  Route::get('/organization/{kode_org}', [SipegController::class, 'getOrganizationByCode']);
});
