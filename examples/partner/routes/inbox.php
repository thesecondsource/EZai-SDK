<?php

use App\Http\Controllers\InboxController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/inbox', [InboxController::class, 'inbox'])->name('inbox');
    Route::get('/inbox/channels', [InboxController::class, 'channels'])->name('inbox.channels');
});
