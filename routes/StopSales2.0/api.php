<?php

use App\Http\Controllers\accommodations\AccommodationBacknetController;
use App\Http\Controllers\accommodations\AccommodationAS400Controller;
use App\Http\Controllers\accommodations\AccommodationGroupController;
use App\Http\Controllers\accommodations\AccommodationMigrationController;
use App\Http\Controllers\agencies\AgencyAS400Controller;
use App\Http\Controllers\agencies\AgencyBacknetController;
use App\Http\Controllers\auth\AuthController;
use App\Http\Controllers\buildings\BuildingAS400Controller;
use App\Http\Controllers\buildings\BuildingBacknetController;
use App\Http\Controllers\buildings\BuildingGroupController;
use App\Http\Controllers\contracts\ContractBacknetController;
use App\Http\Controllers\contracts\ContractsAS400Controller;
use App\Http\Controllers\fees\FeeAS400Controller;
use App\Http\Controllers\fees\FeeBacknetController;
use App\Http\Controllers\offices\OfficeController;
use App\Http\Controllers\periods\PeriodBacknetController;
use App\Http\Controllers\regimes\RegimeAS400Controller;
use App\Http\Controllers\contracts\guarantees\GuaranteeAGPController;
use App\Http\Controllers\reservations\ReserveBacknetController;
use App\Http\Controllers\users\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use App\Http\Controllers\bookings\BookingAS400Controller;
use App\Http\Controllers\buildings\BuildingMigrationAGPController;
use App\Http\Controllers\buildings\BuildingMigrationController;

Route::middleware([
    StartSession::class,
    AddQueuedCookiesToResponse::class,
    ShareErrorsFromSession::class,
    \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
])->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('verifyToken', [UserController::class, 'verifyToken']);
Route::get('verifyUserApp/{user}/{app}', [UserController::class, 'verifyUserApp']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);

    //v funciona igual
    //vx funciona pero no se usa en microservicios
    //x no funciona
    // no se testeo--

    // AS400 - Buildings
    // Obtener edificios por agencia no mapeado
    Route::get('as400/buildings/agency/{agencyId}', [BuildingAS400Controller::class, 'getAgencyBuildings']); //v
    // Obtener edificios por agencia o buildingCode no mapeado desde AS400
    Route::get('as400/buildings/agency/{agencyId}/{idBuilding?}', [BuildingAS400Controller::class, 'getAgencyBuildingByCode']); //v
    // Obtiene un edificio de agencia este mapeado  por codigo de agencia, edificio y sistema
    Route::get('as400/buildings/agencyBuildingIsMapped/{agencyCode}/{agencyBuildingCode}', [BuildingAS400Controller::class, 'getMappedAgencyBuilding']); //v -- 10211/54576
    // Obtiene un edificio mapeado por codigo de agencia y codigo de edificio 
    Route::get('as400/buildings/mappedIn/{agencyId}/{idBuilding}', [BuildingAS400Controller::class, 'getMappedBuilding']); //v
    // Actualiza edificios mapeados de reservas
    Route::get('as400/buildings/updateReservationMapping', [BuildingAS400Controller::class, 'updateReservationMapping']); //v
    // Route::post('as400/buildings/remap', [BuildingsController::class, 'updateMapping']);//x sin modelo y controlador

    // AS400 - Agencies
    // Obtener agencias por id 
    Route::get('as400/agencies/{id?}', [AgencyAS400Controller::class, 'getAgenciesById']); //v

    // AS400 - Accommodations
    // Mapear acomodaciones de reservas
    Route::get('as400/accommodations/mapReservations', [AccommodationAS400Controller::class, 'mapAccommodationsOnReservations']); //v
    // Desmapear acomodaciones de reservas
    Route::get('as400/accommodations/unmapReservations', [AccommodationAS400Controller::class, 'unmapAccommodationsOnReservations']); //v
    // Actualiza acomodaciones mapeadas de reservas
    Route::get('as400/accommodations/updateReservationMapping', [AccommodationAS400Controller::class, 'updateReservationMapping']); //v

    // AS400 - Regimes
    // Actualiza reservas mapeadas
    Route::get('as400/regimes/updateReservationMapping', [RegimeAS400Controller::class, 'updateReservationMapping']); //x no hay permisos de odbc falta contraseña 

    // NEW MODIFIES

    // TO MODIFY START
    // **Hoteles**
    // FILTRAR POR TERCEROS /EXTRANET / HOTELES SIN CONTRATO
    // Obtener los edificios por oficina desde la base de datos backnet -- Stopsales
    Route::get('backnet/buildings/byOffice/{office}', [BuildingBacknetController::class, 'getBuildingsByOfficeFromBacknet']); //v
    // FILTRAR POR TERCEROS /EXTRANET / HOTELES SIN CONTRATO y ARREGLAR EL FILTRADO DE OFICINAS
    // Obtener edificios por oficina desde la base de datos AS400 -- Stopsales
    Route::get('as400/buildings/byOffice/{office}', [BuildingAS400Controller::class, 'getBuildingsByOfficeFromAS400']); //v 
    // Obtener edificios por oficina 
    Route::get('datastudio/buildings/byOffice/{office}', [BuildingGroupController::class, 'getBuildingsByOfficeFromDatastudio']); //v
    // Obtener edificios por oficina desde la base de datos datastudio -- Stopsales?
    Route::get('datastudio/buildings/{office?}/{nameBuilding}', [BuildingGroupController::class, 'getBuildingsByOfficeAndNameFromDatastudio']); //vx
    // Obtener edificios por id de edificios -- Stopsales
    Route::get('backnet/buildings/byIdBuilding/{idBuilding}', [BuildingBacknetController::class, 'getBuildingByIdFromBacknet']); //vx
    // Obtener edificios por id de edificio  -- Stopsales
    Route::get('as400/buildings/byIdBuilding/{idBuilding}', [BuildingAS400Controller::class, 'getBuildingByIdFromAS400']); //vx
    // Obtener edificios por origen e id de edificio -- Stopsales
    Route::get('datastudio/buildings/byOriginAndIdBuilding/{origin}/{idBuilding}', [BuildingGroupController::class, 'getBuildingsByOriginAndId']); //v

    // Obtiene codigo de hotel nombrado por la agencia -- Stopsales
    Route::get('buildingCodeAgency/byBuildingIdAndAgencyId/{origin}/{idBuilding}/{idAgency}', [BuildingGroupController::class, 'getCodeBuildingOfAgency']);
    // Obtener email del hotel por building_id (CODEDI)
    Route::get('as400/buildingsEmails/byIdBuilding/{idBuilding}', [BuildingAS400Controller::class, 'getBuildingEmailByIdFromAS400']);

    // **Acomodaciones**
    // Obtener acomodaciones por id edificio -- Stopsales
    Route::get('backnet/accommodations/byBuildingId/{idBuilding?}/{dateIn}/{dateOut}', [AccommodationBacknetController::class, 'getAccoByBuildingIdFromBacknet']); //v
    // Route::get('backnet/accommodations/byBuildingId/{idBuilding?}', [AccommodationBacknetController::class, 'getAccoByBuildingIdFromBacknet']); //v

    // Obtener acomodaciones por id de edificio -- Stopsales
    Route::get('as400/accommodations/byBuildingId/{idBuilding}/{dateIn}/{dateOut}', [AccommodationAS400Controller::class, 'getAccoByBuildingIdFromAS400']); //v
    //Route::get('as400/accommodations/byBuildingId/{idBuilding?}', [AccommodationAS400Controller::class, 'getAccoByBuildingIdFromAS400']); //v
    // Obtener acomodaciones mapeadas por origen e id edificio -- Stopsales
    Route::get('datastudio/accommodations/byOriginAndIdBuilding/{origin}/{idBuilding}', [AccommodationGroupController::class, 'getMappedAccoByOriginAndBuildingIdFromDatastudio']); //v
    // Obtener Acomodaciones por origen e id de edificio
    Route::get('datastudio/accommodations/byOrigin/IdBuilding/{origin}/{idBuilding}', [AccommodationGroupController::class, 'getAccoByOriginAndBuildingIdFromDatastudio']); //vx
    // Obtener alojamientos por edificio desde la base de datos backnet -- Stopsales
    Route::get('backnet/accommodations/byBuilding/{nameBuilding?}', [AccommodationBacknetController::class, 'getAccoByBuildingFromBacknet']); //vx
    // Obtener acomodaciones por edificio unificando en grupo desde backnet y AS400 -- Stopsales
    Route::get('datastudio/accommodations/byBuilding/{nameBuilding?}/{limit?}', [AccommodationGroupController::class, 'getAccoByBuildingFromDatastudio']); //vx
    // Obtener acomodaciones por nombre de edificio -- Stopsales
    Route::get('as400/accommodations/byBuilding/{nameBuilding?}', [AccommodationAS400Controller::class, 'getAccoByBuildingFromAS400']); //vx

    // Obtener codigo de acomodacion nombrado por la agencia -- Stopsales
    Route::get('accommodationCodeAgency/{origin}/{idBuilding}/{idAgency}/{codeAco}', [AccommodationGroupController::class, 'getCodeAcoOfBuilding']);


    // TO MODIFY END
    Route::get('datastudio/buildings/{office}/{idHotel?}', [BuildingGroupController::class, 'getBuildingsFromDatastudioByHotelToGroupWithHotels']); //x

    // TRAER HOTELES DESDE SUS ORIGENES
    // Obtener edificios por nombre  y oficina 
    Route::get('as400/buildings/byHotel/{hotelname?}/{office?}/{limit}', [BuildingAS400Controller::class, 'getBuildingsByNameAndOfficeFromAS400']); //v
    // Obtener edificios por nombre y oficina
    Route::get('backnet/buildings/byHotel/{hotelname?}/{office?}/{limit}', [BuildingBacknetController::class, 'getBuildingsByNameAndOfficeFromBacknet']); //v

    // **Contratos**
    // Obtener contratos por id de contrato desde backnet
    Route::get('backnet/buildings/bycontract/{idContract}', [ContractBacknetController::class, 'getContractByIdFromBacknet']); //v  id ejemplo 162639 Buscar por id de contrato??
    // Obtener contraros por id de edificio
    Route::get('backnet/contracts/byBuilding/{byBuildingId}', [ContractBacknetController::class, 'getContractsByBuildingFromBacknet']); //v -2075 TRAER CONTRATOS CON ID HOTEL
    // Obtener contratos no activos por id de edificio
    Route::get('backnet/offcontracts/byBuilding/{byBuildingId}', [ContractBacknetController::class, 'getOffContractsByBuildingFromBacknet']); //v  TRAER CONTRATOS NO ACTIVOS CON ID HOTEL
    // Obtener contraros por id de edificio
    Route::get('as400/contracts/bybuilding/{idsBuildings}', [ContractsAS400Controller::class, 'getContractsByBuildingFromAS400']); //v id ejemplo 1291
    // **Usuarios**
    // Comprobar si usuarios de andromeda estan autenticados
    Route::get('authentication/user/{user}/{hashedPassword}', [UserController::class, 'authenticateUser']); //v?
    // **Contratos**
    // Obtener contratos por id de edificio,id acomodacion,fecha de entrada y fecha de salida -- Stopsales
    Route::get('as400/contracts/byBuilding/{idBuilding}/{codeAcco}/{dateIn}/{dateOut}', [ContractsAS400Controller::class, 'getContractsByBuildingAndAccoAndDatesFromAS400']); //v
    // Obtener contratos por id de edificio,id acomodacion,fecha de entrada y fecha de salida -- Stopsales
    Route::get('backnet/contracts/byBuilding/{idBuilding}/{codeAcco}/{dateIn}/{dateOut}', [ContractBacknetController::class, 'getContractsByBuildingAndAccoAndDatesFromBacknet']); //v
    //Route::get('datastudio/buildings/byOriginAndIdBuilding/{origin}/{idBuilding}', [BuildingGroupController::class, 'getBuildingsFromDatastudioByOriginAndIdBuilding']); //v repetida
    // **Tarifas**
    // Obtener tarifas por ide de edificio, id acomodacion, fecha de entrada y de salida -- Stopsales
    Route::get('as400/fees/byBuilding/{idBuilding}/{codeAcco}/{dateIn}/{dateOut}/{officeCode}', [FeeAS400Controller::class, 'getFeesByBuildingAndAccAndDatesFromAS400']); //v
    // Obtener tarifas por ide de edificio, id acomodacion, fecha de entrada y de salida -- Stopsales
    Route::get('backnet/fees/byBuilding/{idBuilding}/{codeAcco}/{dateIn}/{dateOut}/{idContracts?}', [FeeBacknetController::class, 'getFeesByBuildingAndAccAndDatesFromBacknet']); //v
    //-----------------------------------------------------------------------------------------------------
    // **Oficinas**
    // Obtener todas las oficinas desde la base de datos usuarios -- Stopsales
    Route::get('users/offices', [OfficeController::class, 'getAllOfficesFromAndromeda']); //--- 
    // **Usuarios
    // Obtener todas los usuarios con oficina desde la base de datos usuarios.
    Route::get('/users', [UserController::class, 'getAllUsersFromAndromeda']);

    //-------------------------- ContratosRegimenes --------------------------

    Route::get(
        'backnet/contractsByRegimes/byBuilding/{idBuilding}/{codeAcco}/{dateIn}/{dateOut}/{regCode}',
        [ContractBacknetController::class, 'getContractsByBuildingAccoDatesAndRegimen']
    );

    Route::get('/as400/contractsByRegimes/{idBuilding}/{idAcco}/{dateIn}/{dateOut}/{regCodes}', [ContractsAS400Controller::class, 'getContractsByBuildingAccoDatesAndRegimenFromAS400']);

    //-------------------------- GARANTIAS --------------------------

    Route::get('guarantees/byOriginAndBuilding/{origin}/{idBuilding}', [GuaranteeAGPController::class, 'getGuaranteesByOriginAndBuildingId']);

    //--------------------- MIGRACION DE DATOS ----------------------

    Route::get('/migrate/accommodations', [AccommodationMigrationController::class, 'getOldRecords']);
    Route::get('/migrate/buildings', [BuildingMigrationController::class, 'getOldRecords']);
    Route::get('/migrate/buildingAgp', [BuildingMigrationAGPController::class, 'getOldRecords']);

    //-------------------------- OTROS --------------------------

    //Buildings
    Route::get('backnet/buildings/bycity/{city?}', [BuildingBacknetController::class, 'getBuildingsByCityFromBacknet']);
    //Offices
    Route::get('backnet/offices', [OfficeController::class, 'getAllOfficesFromBacknet']);
    //Accommodatios
    Route::get('as400/accommodations/sidetours', [AccommodationAS400Controller::class, 'getAccommodationsSidetours']);
    //Agencies
    Route::get('backnet/allAgencies', [AgencyBacknetController::class, 'getAllAgencies']);
    //Reservation
    Route::get('backnet/reservations/bybuilding/{nameBuilding?}', [ReserveBacknetController::class, 'getReservationsByBuildingFromBacknet']);
    //Periods
    Route::get('backnet/periods/{contractname?}', [PeriodBacknetController::class, 'getPeriodsbyContractNameFromBacknet']);
    Route::get('backnet/periods/bycontract/{contractId}', [PeriodBacknetController::class, 'getPeriodsByContractIdFromBacknet']);
    //Rates
    Route::get('backnet/fees/bycontract/{contractId}', [FeeBacknetController::class, 'getFeesByContractIdFromBacknet']);
    Route::get('una/prueba/{idsBuildings}', [BookingAS400Controller::class, 'getBookPendingXMLByBuildingIdsFromAS400']);
});
