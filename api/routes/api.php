<?php

use App\Http\Controllers\WeatherUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('cache.headers:public;max_age=60;etag')->group(function () {
    Route::get('/users/weather', [WeatherUserController::class, 'index'])->middleware('throttle:api');;
    Route::get('/user/{id}/weather', [WeatherUserController::class, 'show'])->middleware('throttle:api');
});
