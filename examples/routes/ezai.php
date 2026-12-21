<?php

// Include from routes/web.php:  require __DIR__.'/ezai.php';

use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

// The endpoint EZ AI calls for reports (signed; CSRF is skipped for this one route).
Route::ezaiTools();

// The support page of the signed-in user.
Route::get('/support', SupportController::class)->middleware('auth');
