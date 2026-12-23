<?php

use App\Http\Controllers\Api\MobileApiController;
use Illuminate\Support\Facades\Route;

Route::post('/mobile/login', [MobileApiController::class, 'login']);
Route::get('/mobile/me', [MobileApiController::class, 'me']);
Route::get('/mobile/attendance', [MobileApiController::class, 'attendance']);
Route::get('/mobile/fees', [MobileApiController::class, 'fees']);
