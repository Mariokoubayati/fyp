<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('page', [
        'title' => 'Campus life in one place',
        'message' => 'UniCircle is a phone app for university students. Open it on your phone to sign in.',
    ]);
});
