<?php

use App\Http\Controllers\accommodations\AccommodationAS400Controller;
use App\Http\Controllers\accommodations\AccommodationBacknetController;
use App\Http\Controllers\accommodations\AccommodationGroupController;
use App\Http\Controllers\integraciones\IntegracionController;
use App\Http\Controllers\auth\AuthController;
use App\Http\Controllers\buildings\BuildingAS400Controller;
use App\Http\Controllers\buildings\BuildingBacknetController;
use App\Http\Controllers\buildings\BuildingGroupController;
use App\Http\Controllers\regimes\RegimeAS400Controller;
use App\Http\Controllers\regimes\RegimeBacknetController;
use App\Http\Controllers\regimes\RegimeGroupController;
use App\Http\Controllers\reservations\ReserveAS400Controller;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Controllers\reservations\ReserveGroupController;

Route::middleware([
    \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
    StartSession::class,
    AddQueuedCookiesToResponse::class,
    ShareErrorsFromSession::class,
])->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    //---------------------------------- INTEGRACIONES ----------------------------------
});

// ------------------------------------ RESERVAS ------------------------------------
// Obtener reservas por código de agencia y fechas de proceso ------- 10148/2024-07-09/2024-07-10/5
Route::get('integraciones/reservations/get/byAgencyAndProcessDate/{agencyCode}/{processDateFrom}/{processDateTo}/{office}', [ReserveGroupController::class, 'getReservationsByAgencyAndProcessDate']);

//Nuevo: Obtener reservas por Refernecia Externa:
//byExternalRefence
Route::get('integraciones/reservations/get/byReference/{externalReference}/', [ReserveGroupController::class, 'getReservationsByReference']);

// Obtener reservas por fechas de proceso
Route::get('integraciones/reservations/get/byProcessDate/{processDateFrom}/{processDateTo}/', [ReserveGroupController::class, 'getReservationsByProcessDate']);
Route::post('integraciones/reservations/edit-external-building', [ReserveAS400Controller::class, 'editExternalBuilding']); //**OK


// ----------------------------------- EDIFICIOS -----------------------------------

// Obtener edificios de Sidetours por ID de edificio
Route::get('integraciones/buildings/sidetours/{idBuilding?}', [BuildingAS400Controller::class, 'getSidetoursBuildingFromAS400']);
// Obtener edificios no mapeados por código de agencia
Route::get('integraciones/buildings/agency/unmapped/{agencyId}', [BuildingAS400Controller::class, 'getUnamappedAgencyBuildings']);
// Obtener edificios mapeados por agencia, ID de edificio y sistema Hub
Route::get('integraciones/buildings/mapped/{agency}/{idBuilding?}/{systemHub?}', [BuildingGroupController::class, 'getMappedBuildings']);
// Mapear hotel a un edificio
Route::post('integraciones/buildings/map', [BuildingAS400Controller::class, 'setMappedBuildingsToAS400']); //**OK
// Mapear hotel a un edificio en Backnet
Route::post('integraciones/buildings/mapBacknet', [BuildingBacknetController::class, 'setMappedBuildingsToBacknet']); //**OK
// Desmapear un hotel
Route::delete('integraciones/buildings/unmap', [BuildingAS400Controller::class, 'unmapBuildingsFromAS400']); //**OK
// Obtener agencias con edificios mapeados
Route::get('integraciones/buildings/mappedByAgency', [BuildingGroupController::class, 'getAgenciesWithMappedBuildings']);
// Obtener edificios de Sidetours Backnet por ID de edificio
Route::get('integraciones/buildings/sidetoursBacknet/{idBuilding?}', [BuildingBacknetController::class, 'getSidetoursBuildingsBacknet']);
// Obtener edificios no mapeados
Route::get('integraciones/buildings/unmapped', [BuildingGroupController::class, 'getUnmappedBuildings']);

// --------------------------------- ACOMODACIONES ---------------------------------

// Obtener acomodaciones duplicadas por agencia, código acomodacion de edificio y sistema y periodo de fecha ------ 10148/DB/D/0/A/2024-07-27/2024-08-03
Route::get(
    'integraciones/accommodations/duplicates/{codeAgency}/{accommodationCodeAgency}/{accommodationCodeSidetours}/{buildingCodeSidetours}/{systemHub}/{startDate}/{endDate}',
    [AccommodationAS400Controller::class, 'getDuplicateAccommods']
);
// Obtener acomodaciones mapeadas por agencia, código de edificio y sistema Hub
Route::get('integraciones/accommodations/mapped/{agencyId}/{buildingCode?}/{systemHub?}', [AccommodationGroupController::class, 'getMappedAccoByAgencyAndBuilding']);
// Mapear una acomodación
Route::post('integraciones/accommodations/map', [AccommodationAS400Controller::class, 'setMappedAccoToAS400']); //**OK
// Mapear una acomodación en Backnet
Route::post('integraciones/accommodations/mapBacknet', [AccommodationBacknetController::class, 'setMappedAccoToBacknet']); //**OK
// Desmapear una acomodación
Route::delete('integraciones/accommodations/unmap', [AccommodationAS400Controller::class, 'unmapAccoFromAS400']); //**OK
// Obtener agencias con acomodaciones mapeadas
Route::get('integraciones/accommodations/mappedByAgency', [AccommodationGroupController::class, 'getAgenciesWithMappedAcco']);
// Obtener acomodaciones de Sidetours Backnet por ID de edificio y agencia -------- 2604/61
Route::get('integraciones/accommodations/sidetoursBacknet/{builgingId?}/{agencyId?}', [AccommodationBacknetController::class, 'getAccoByBuildingidAgencyid']);
// Obtener acomodaciones de Sidetours
Route::get('integraciones/accommodations/sidetours', [AccommodationAS400Controller::class, 'getSidetoursAcco']);
// Obtener acomodaciones no mapeadas por oficina, agencia y edificio
Route::get('integraciones/accommodations/unmapped/{office?}/{agencyId?}/{buildingId?}', [AccommodationGroupController::class, 'getUnmappedAcco']);

// ----------------------------------- REGÍMENES -----------------------------------

// **Regímenes**
// Obtener regímenes mapeados por agencia y edificio --- /10148/
Route::get('integraciones/regimes/mapped/{agencyId}/{buildingId?}', [RegimeGroupController::class, 'getMappedRegimes']);
// Mapear un régimen
Route::post('integraciones/regimes/map', [RegimeAS400Controller::class, 'setMappedRegimesToAS400']); //**OK
// Mapear un régimen en Backnet
Route::post('integraciones/regimes/mapBacknet', [RegimeBacknetController::class, 'setMappedRegimesToBacknet']); //**OK
// Desmapear un régimen
Route::delete('integraciones/regimes/unmap', [RegimeAS400Controller::class, 'unmapRegimesFromAS400']); //**OK
// Obtener agencias con regímenes mapeados
Route::get('integraciones/regimes/mappedByAgency', [RegimeGroupController::class, 'getAgenciesWithMappedRegimes']);
// Obtener regímenes de Sidetours
Route::get('integraciones/regimes/sidetours', [RegimeGroupController::class, 'getSidetoursRegimes']);
// Obtener regímenes no mapeados por oficina, agencia y edificio
Route::get('integraciones/regimes/unmapped/{office?}/{agencyId?}/{buildingId?}', [RegimeGroupController::class, 'getUnmappedRegimes']);
