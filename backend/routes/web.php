<?php

use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('page', [
        'title' => 'Campus life in one place',
        'message' => 'UniCircle is a phone app for university students. Open it on your phone to sign in.',
    ]);
});

// No session and no cookies on these.
Route::withoutMiddleware('web')->group(function (): void {
    Route::get('photos/{file}', PhotoController::class)->where('file', '[A-Za-z0-9]{40}\.jpg')->name('photos.show');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'show'])->middleware('throttle:30,1')->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
