<?php

use App\Http\Controllers\PublicProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/share/{project:public_token}', PublicProjectController::class)
    ->middleware('signed')
    ->name('projects.public');
