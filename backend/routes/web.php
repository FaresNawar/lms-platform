<?php

use Illuminate\Support\Facades\Route;

// This app is an API only; the React frontend lives in /frontend.
Route::get('/', fn () => ['name' => config('app.name'), 'api' => url('/api')]);
