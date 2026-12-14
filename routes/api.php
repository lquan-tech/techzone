<?php

use App\Http\Controllers\SePayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/sepay', SePayWebhookController::class)
    ->middleware('throttle:120,1,sepay:')->name('payments.sepay');
