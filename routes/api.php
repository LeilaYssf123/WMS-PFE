<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\ZoneController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\StockUnitController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ReceptionController;
use App\Http\Controllers\Api\ReceptionLineController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\InventoryLineController;
use App\Http\Controllers\Api\InventoryDashboardController;
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\OrderLineController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\OrderAllocationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AiForecastController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);
Route::post('check-email', [AuthController::class, 'checkEmail']);
Route::post('check-cin', [AuthController::class, 'checkCin']);
Route::post('forgot-password', [PasswordResetController::class, 'forgotPassword']);
Route::post('reset-password', [PasswordResetController::class, 'resetPassword']);

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::put('/profile/update', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'changePassword']);

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */

    Route::get('users/pending-admins', [UserController::class, 'pendingAdmins']);
    Route::get('users/trashed', [UserController::class, 'trashed']);
    Route::post('users/{id}/restore', [UserController::class, 'restore']);

    Route::post('users/{user}/approve-admin', [UserController::class, 'approveAdmin']);
    Route::post('users/{user}/reject-admin', [UserController::class, 'rejectAdmin']);
    Route::post('users/{user}/block', [UserController::class, 'block']);
    Route::post('users/{user}/unblock', [UserController::class, 'unblock']);

    Route::put('/admins/{id}/approve', [UserController::class, 'approveAdmin']);
    Route::put('/users/{user}/approve', [UserController::class, 'approveAdmin']);

    Route::apiResource('users', UserController::class);

    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    Route::get('articles/trashed', [ArticleController::class, 'trashed']);
    Route::post('articles/{id}/restore', [ArticleController::class, 'restore']);
    Route::apiResource('articles', ArticleController::class);

    Route::get('clients/trashed', [ClientController::class, 'trashed']);
    Route::post('clients/{id}/restore', [ClientController::class, 'restore']);
    Route::apiResource('clients', ClientController::class);

    Route::get('warehouses/trashed', [WarehouseController::class, 'trashed']);
    Route::post('warehouses/{id}/restore', [WarehouseController::class, 'restore']);
    Route::apiResource('warehouses', WarehouseController::class);

    Route::get('zones/trashed', [ZoneController::class, 'trashed']);
    Route::post('zones/{id}/restore', [ZoneController::class, 'restore']);
    Route::apiResource('zones', ZoneController::class);

    Route::get('locations/trashed', [LocationController::class, 'trashed']);
    Route::post('locations/{id}/restore', [LocationController::class, 'restore']);
    Route::apiResource('locations', LocationController::class);

    Route::get('stock-units/trashed', [StockUnitController::class, 'trashed']);
    Route::post('stock-units/{id}/restore', [StockUnitController::class, 'restore']);
    Route::apiResource('stock-units', StockUnitController::class);

    Route::get('suppliers/trashed', [SupplierController::class, 'trashed']);
    Route::post('suppliers/{id}/restore', [SupplierController::class, 'restore']);
    Route::apiResource('suppliers', SupplierController::class);

    /*
    |--------------------------------------------------------------------------
    | Receptions
    |--------------------------------------------------------------------------
    */

    Route::get('receptions/trashed', [ReceptionController::class, 'trashed']);
    Route::post('receptions/{id}/restore', [ReceptionController::class, 'restore']);

    Route::post('receptions/{reception}/at-quay', [ReceptionController::class, 'markAtQuay']);
    Route::post('receptions/{reception}/start', [ReceptionController::class, 'startProcessing']);
    Route::post('receptions/{reception}/complete', [ReceptionController::class, 'complete']);
    Route::post('receptions/{reception}/cancel', [ReceptionController::class, 'cancel']);
    Route::post('receptions/{reception}/documents/reception-note', [ReceptionController::class, 'generateReceptionNote']);

    Route::apiResource('receptions', ReceptionController::class);

    Route::get('reception-lines/trashed', [ReceptionLineController::class, 'trashed']);
    Route::post('reception-lines/{id}/restore', [ReceptionLineController::class, 'restore']);
    Route::apiResource('reception-lines', ReceptionLineController::class);

    /*
    |--------------------------------------------------------------------------
    | Inventories
    |--------------------------------------------------------------------------
    */

    Route::get('inventories/stats', [InventoryDashboardController::class, 'stats']);
    Route::get('inventories/alerts', [InventoryDashboardController::class, 'alerts']);

    Route::get('inventories/trashed', [InventoryController::class, 'trashed']);
    Route::post('inventories/{id}/restore', [InventoryController::class, 'restore']);

    Route::post('inventories/{inventory}/launch', [InventoryController::class, 'launch']);
    Route::post('inventories/{inventory}/validate', [InventoryController::class, 'validateInventory']);
    Route::post('inventories/{inventory}/documents/report', [InventoryController::class, 'generateInventoryReport']);

    Route::apiResource('inventories', InventoryController::class);

    Route::get('inventory-lines/trashed', [InventoryLineController::class, 'trashed']);
    Route::post('inventory-lines/{id}/restore', [InventoryLineController::class, 'restore']);

    Route::get('inventories/{inventory}/lines', [InventoryLineController::class, 'index']);
    Route::post('inventories/{inventory}/lines', [InventoryLineController::class, 'store']);
    Route::put('inventory-lines/{line}', [InventoryLineController::class, 'update']);
    Route::delete('inventory-lines/{line}', [InventoryLineController::class, 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | Customer Orders
    |--------------------------------------------------------------------------
    */

    Route::get('customer-orders/trashed', [CustomerOrderController::class, 'trashed']);
    Route::post('customer-orders/{id}/restore', [CustomerOrderController::class, 'restore']);

    Route::post('/customer-orders/{id}/simulate', [CustomerOrderController::class, 'simulate']);
    Route::get('/customer-orders/{id}/analyze', [CustomerOrderController::class, 'analyze']);
    Route::get('/customer-orders/{id}/predict', [CustomerOrderController::class, 'predict']);

    Route::post('customer-orders/{order}/confirm', [CustomerOrderController::class, 'confirm']);
    Route::post('customer-orders/{order}/ship', [CustomerOrderController::class, 'ship']);

    Route::apiResource('customer-orders', CustomerOrderController::class);

    Route::get('customer-orders/{order}/lines', [OrderLineController::class, 'index']);
    Route::post('customer-orders/{order}/lines', [OrderLineController::class, 'store']);
    Route::put('order-lines/{line}', [OrderLineController::class, 'update']);
    Route::delete('order-lines/{line}', [OrderLineController::class, 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | Documents Center
    |--------------------------------------------------------------------------
    */

    Route::get('documents', [DocumentController::class, 'index']);
    Route::get('documents/{id}', [DocumentController::class, 'show']);
    Route::delete('documents/{id}', [DocumentController::class, 'destroy']);

    Route::get('customer-orders/{order}/documents', [DocumentController::class, 'orderDocuments']);
    Route::post('customer-orders/{order}/documents/upload', [DocumentController::class, 'uploadForOrder']);
    Route::post('customer-orders/{order}/documents/delivery-note', [DocumentController::class, 'generateDeliveryNote']);
    Route::post('customer-orders/{order}/documents/picking-list', [DocumentController::class, 'generatePickingList']);
    Route::post('customer-orders/{order}/documents/delivery-note/regenerate', [DocumentController::class, 'regenerateDeliveryNote']);
    Route::post('customer-orders/{order}/documents/picking-list/regenerate', [DocumentController::class, 'regeneratePickingList']);

    Route::get('packages/{package}/documents', [DocumentController::class, 'packageDocuments']);
    Route::post('packages/{package}/documents/upload', [DocumentController::class, 'uploadForPackage']);

    /*
    |--------------------------------------------------------------------------
    | Packages
    |--------------------------------------------------------------------------
    */

    Route::get('customer-orders/{order}/packages', [PackageController::class, 'indexByOrder']);
    Route::post('customer-orders/{order}/packages', [PackageController::class, 'store']);

    Route::get('packages/{id}', [PackageController::class, 'show']);
    Route::put('packages/{id}', [PackageController::class, 'update']);
    Route::delete('packages/{id}', [PackageController::class, 'destroy']);

    Route::post('packages/{id}/documents/label', [PackageController::class, 'generateLabel']);

    /*
    |--------------------------------------------------------------------------
    | Order Allocations / Picking
    |--------------------------------------------------------------------------
    */

    Route::post('order-allocations/{allocation}/pick', [OrderAllocationController::class, 'pick']);
    Route::post('order-allocations/{allocation}/unpick', [OrderAllocationController::class, 'unpick']);

    Route::post('/ai/forecasts/generate', [AiForecastController::class, 'generate']);
    Route::get('/ai/forecasts', [AiForecastController::class, 'index']);
});