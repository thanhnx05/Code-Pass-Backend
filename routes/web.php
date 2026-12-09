<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name', 'CodePass API'),
        'status' => 'online',
        'version' => '1.0.0',
        'timestamp' => now()->toISOString(),
    ]);
});
