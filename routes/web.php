<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'service' => 'commerce-core',
    'version' => 'v1',
    'status' => 'ok',
]));
