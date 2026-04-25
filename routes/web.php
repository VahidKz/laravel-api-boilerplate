<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'data' => [
            'service' => config('app.name'),
            'status' => 'ok',
        ],
        'message' => 'Laravel API boilerplate is running.',
        'errors' => [],
    ]);
});

