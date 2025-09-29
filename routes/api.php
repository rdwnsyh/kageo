<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SipegController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('pegawai')->group(function () {
  Route::get('{nip}', [SipegController::class, 'getEmployee'])->name('api.pegawai.getByNip');
  Route::get('session/data', [SipegController::class, 'getPegawaiFromSession']);
  Route::get('sso-info/{nip}', [SipegController::class, 'getSsoInfo'])->name('api.pegawai.ssoInfo');
});
