<?php

use App\Api\Controllers\CarsController;
use App\Api\Controllers\GroupsController;
use App\Api\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/status', [StatusController::class, 'status']);

Route::middleware(['request.json'])->group(function () {
    Route::put('/cars', [CarsController::class, 'updateCars']);
    Route::post('/journey', [GroupsController::class, 'requestJourney']);
});

Route::middleware(['request.form'])->group(function () {
    Route::post('/dropoff', [GroupsController::class, 'requestDropoff']);
    Route::post('/locate', [GroupsController::class, 'locate']);
});
