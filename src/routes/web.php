<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('estado');
});

Route::get('/estado', StatusController::class)->name('estado');
