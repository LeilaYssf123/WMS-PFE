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
    | Users
    |--------------------------------------------------------------------------
    */

    Route::get('users/pending-admins', [UserController::class, 'pendingAdmins']);
    Route::post('users/{user}/approve-admin', [UserController::class, 'approveAdmin']);
    Route::post('users/{user}/reject-admin', [UserController::class, 'rejectAdmin']);
    Route::apiResource('users', UserController::class);
    Route::post('users/{user}/block', [UserController::class, 'block']);
    Route::post('users/{user}/unblock', [UserController::class, 'unblock']);
    Route::put('/admins/{id}/approve', [UserController::class, 'approveAdmin']);
    Route::put('/users/{user}/approve', [UserController::class, 'approveAdmin']);

    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    Route::apiResource('articles', ArticleController::class);
    Route::apiResource('clients', ClientController::class);
    Route::apiResource('warehouses', WarehouseController::class);
    Route::apiResource('zones', ZoneController::class);
    Route::apiResource('locations', LocationController::class);
    Route::apiResource('stock-units', StockUnitController::class);
    Route::apiResource('suppliers', SupplierController::class);

    /*
    |--------------------------------------------------------------------------
    | Receptions
    |--------------------------------------------------------------------------
    */

    Route::apiResource('receptions', ReceptionController::class);
    Route::apiResource('reception-lines', ReceptionLineController::class);

    Route::post('receptions/{reception}/at-quay', [ReceptionController::class, 'markAtQuay']);
    Route::post('receptions/{reception}/start', [ReceptionController::class, 'startProcessing']);
    Route::post('receptions/{reception}/complete', [ReceptionController::class, 'complete']);
    Route::post('receptions/{reception}/cancel', [ReceptionController::class, 'cancel']);
    Route::post('receptions/{reception}/documents/reception-note', [ReceptionController::class, 'generateReceptionNote']);

    /*
    |--------------------------------------------------------------------------
    | Inventories
    |--------------------------------------------------------------------------
    */

    Route::get('inventories/stats', [InventoryDashboardController::class, 'stats']);
    Route::get('inventories/alerts', [InventoryDashboardController::class, 'alerts']);

    Route::apiResource('inventories', InventoryController::class);

    Route::get('inventories/{inventory}/lines', [InventoryLineController::class, 'index']);
    Route::post('inventories/{inventory}/lines', [InventoryLineController::class, 'store']);
    Route::put('inventory-lines/{line}', [InventoryLineController::class, 'update']);
    Route::delete('inventory-lines/{line}', [InventoryLineController::class, 'destroy']);

    Route::post('inventories/{inventory}/launch', [InventoryController::class, 'launch']);
    Route::post('inventories/{inventory}/validate', [InventoryController::class, 'validateInventory']);
    Route::post('inventories/{inventory}/documents/report', [InventoryController::class, 'generateInventoryReport']);

    /*
    |--------------------------------------------------------------------------
    | Customer Orders
    |--------------------------------------------------------------------------
    */

    Route::apiResource('customer-orders', CustomerOrderController::class);

    Route::get('customer-orders/{order}/lines', [OrderLineController::class, 'index']);
    Route::post('customer-orders/{order}/lines', [OrderLineController::class, 'store']);
    Route::put('order-lines/{line}', [OrderLineController::class, 'update']);
    Route::delete('order-lines/{line}', [OrderLineController::class, 'destroy']);

    Route::post('customer-orders/{order}/confirm', [CustomerOrderController::class, 'confirm']);
    Route::post('customer-orders/{order}/ship', [CustomerOrderController::class, 'ship']);

    Route::post('/customer-orders/{id}/simulate', [CustomerOrderController::class, 'simulate']);
    Route::get('/customer-orders/{id}/analyze', [CustomerOrderController::class, 'analyze']);
    Route::get('/customer-orders/{id}/predict', [CustomerOrderController::class, 'predict']);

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

    // ✅ AJOUT VERSIONING (sans rien casser)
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
});