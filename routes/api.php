<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SipegController;
use App\Http\Controllers\Api\WilayahTestController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['as' => 'api.'], function () {
  Route::get('sipeg/get_employee_person', [SipegController::class, 'getEmployeeByPersonId'])->name('pegawai.getEmployeeByPersonId');
  Route::get('sipeg/get_name_employee', [SipegController::class, 'searchEmployees'])->name('pegawai.searchEmployees');
  Route::get('sipeg/get_organizations', [SipegController::class, 'getOrganizations'])->name('pegawai.getOrganizations');
  Route::get('sipeg/get_employee_by_nip', [SipegController::class, 'getEmployeeByNip'])->name('pegawai.getEmployeeByNip');
  Route::get('sipeg/get_organization_by_code', [SipegController::class, 'getOrganizationByCode'])->name('pegawai.getOrganizationByCode');

  // Route baru untuk get employees by organization code
  Route::get('sipeg/get_employees_by_org', [SipegController::class, 'getEmployeesByOrganization'])->name('pegawai.getEmployeesByOrganization');

  // Test Wilayah API Endpoints
  Route::prefix('test-wilayah')->group(function () {
    Route::get('provinsi', [WilayahTestController::class, 'getProvinsi'])->name('wilayah.test.provinsi');
    Route::get('kota/{provinsi_id}', [WilayahTestController::class, 'getKota'])->name('wilayah.test.kota');
    Route::get('kecamatan/{kota_id}', [WilayahTestController::class, 'getKecamatan'])->name('wilayah.test.kecamatan');
    Route::get('desa/{kecamatan_id}', [WilayahTestController::class, 'getDesa'])->name('wilayah.test.desa');
    Route::get('clear-cache', [WilayahTestController::class, 'clearCache'])->name('wilayah.test.clearCache');
  });
});
