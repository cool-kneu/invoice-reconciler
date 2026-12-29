<?php

use App\Modules\Auth\Http\ShowLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', ShowLoginController::class)->name('auth.login');
