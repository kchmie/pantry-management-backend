<?php

use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'status' => 'up',
    'version' => '1.0.0',
]));
Route::post('/register', [RegisterController::class, 'register']);
