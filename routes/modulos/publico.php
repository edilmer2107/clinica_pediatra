<?php

use App\Http\Controllers\SeguimientoNotificacionController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/n/{token}.gif', [SeguimientoNotificacionController::class, 'pixel'])
        ->where('token', '[A-Za-z0-9]{40}')->name('notificaciones.pixel');
    Route::get('/n/{token}', [SeguimientoNotificacionController::class, 'abrir'])
        ->where('token', '[A-Za-z0-9]{40}')->name('notificaciones.abrir');
});

// Pasarela de pagos (Mercado Pago): retorno del checkout y notificaciones (webhook)
Route::get('/pagos/retorno', [\App\Http\Controllers\Facturacion\PagoEnLineaController::class, 'retorno'])->middleware('throttle:30,1')->name('pagos.retorno');
Route::post('/webhooks/mercadopago', [\App\Http\Controllers\Facturacion\PagoEnLineaController::class, 'webhook'])->middleware('throttle:120,1')->name('pagos.webhook');
