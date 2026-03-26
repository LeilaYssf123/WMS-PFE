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
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\OrderLineController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\OrderAllocationController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes (auth:sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // Current authenticated user
    Route::get('/me', function (Request $request) {
        return $request->user();
    });

    /*
    |--------------------------------------------------------------------------
    | Users Management
    |--------------------------------------------------------------------------
    */
    Route::apiResource('users', UserController::class);

    /*
    |--------------------------------------------------------------------------
    | Core CRUD
    |--------------------------------------------------------------------------
    */
    Route::apiResource('articles', ArticleController::class);
    Route::apiResource('clients', ClientController::class);
    Route::apiResource('warehouses', WarehouseController::class);
    Route::apiResource('zones', ZoneController::class);
    Route::apiResource('locations', LocationController::class);
    Route::apiResource('stock-units', StockUnitController::class);
    Route::apiResource('suppliers', SupplierController::class);
    Route::apiResource('receptions', ReceptionController::class);
    Route::apiResource('reception-lines', ReceptionLineController::class);

    /*
    |--------------------------------------------------------------------------
    | Inventory (WMS Core Module)
    |--------------------------------------------------------------------------
    */
    Route::apiResource('inventories', InventoryController::class);

    // Inventory Lines
    Route::get('inventories/{inventory}/lines', [InventoryLineController::class, 'index']);
    Route::post('inventories/{inventory}/lines', [InventoryLineController::class, 'store']);
    Route::put('inventory-lines/{line}', [InventoryLineController::class, 'update']);
    Route::delete('inventory-lines/{line}', [InventoryLineController::class, 'destroy']);

    // Inventory Workflow
    Route::post('inventories/{inventory}/launch', [InventoryController::class, 'launch']);
    Route::post('inventories/{inventory}/validate', [InventoryController::class, 'validateInventory']);

    /*
    |--------------------------------------------------------------------------
    | Customer Orders
    |--------------------------------------------------------------------------
    */
    Route::apiResource('customer-orders', CustomerOrderController::class);

    // nested lines
    Route::get('customer-orders/{order}/lines', [OrderLineController::class, 'index']);
    Route::post('customer-orders/{order}/lines', [OrderLineController::class, 'store']);

    Route::put('order-lines/{line}', [OrderLineController::class, 'update']);
    Route::delete('order-lines/{line}', [OrderLineController::class, 'destroy']);

    Route::post('customer-orders/{order}/confirm', [CustomerOrderController::class, 'confirm']);
    Route::post('customer-orders/{order}/ship', [CustomerOrderController::class, 'ship']);

    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */
    Route::get('documents', [DocumentController::class, 'index']);
    Route::get('documents/{id}', [DocumentController::class, 'show']);
    Route::delete('documents/{id}', [DocumentController::class, 'destroy']);

    // Delivery note
    Route::post('customer-orders/{order}/documents/delivery-note', [DocumentController::class, 'generateDeliveryNote']);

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
    | Order Allocations
    |--------------------------------------------------------------------------
    */
    Route::post('order-allocations/{allocation}/pick', [OrderAllocationController::class, 'pick']);
    Route::post('order-allocations/{allocation}/unpick', [OrderAllocationController::class, 'unpick']);

});

Route::post('register', [AuthController::class, 'register']);

Route::post('/check-email', [AuthController::class, 'checkEmail']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::delete('/users/{user}', [UserController::class, 'destroy']);
