<?php

use App\Http\Controllers\NgpaRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/', [NgpaRegistrationController::class, 'index'])->name('ngpa.register');

Route::post('/register', [NgpaRegistrationController::class, 'store'])
    ->name('register');

Route::get('/pincode/{pincode}', [NgpaRegistrationController::class, 'pincodeLookup'])
    ->where('pincode', '[0-9]{6}')
    ->name('ngpa.pincode');