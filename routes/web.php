<?php

use Alhadi\Commission\app\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;

Route::fallback(function () {
    return [
        'error' => '404 Not Found',
        'status' => false,
    ];
});