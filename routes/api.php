<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SipegController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['as' => 'api.'], function () {
  // Employee API routes
  Route::get('pegawai/{nip}', [SipegController::class, 'getPegawaiByNip'])
    ->name('pegawai.getByNip');
  Route::get('pegawai/session/data', [SipegController::class, 'getPegawaiFromSession'])
    ->name('pegawai.getFromSession');
  Route::get('pegawai/sso-info/{nip}', [SipegController::class, 'getSsoInfo'])
    ->name('pegawai.ssoInfo');
});
