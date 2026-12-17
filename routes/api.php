<?php

use App\Http\Controllers\EquipmentController;
use Illuminate\Support\Facades\Route;

Route::get('/equipos', [EquipmentController::class, 'index']);
Route::post('/validar-equipos', [EquipmentController::class, 'validateCodes']);
