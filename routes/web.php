<?php

use Illuminate\Support\Facades\Route;

Route::fallback(function () {
    return [
        'error' => '404 Not Found',
        'status' => false,
    ];
});