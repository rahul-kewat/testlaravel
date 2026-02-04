<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DispatchCommandController;

Route::post('/dispatch/commands', [DispatchCommandController::class, 'store']);
