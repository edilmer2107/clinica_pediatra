<?php

use App\Http\Controllers\Api\FhirApiController;
use Illuminate\Support\Facades\Route;

/*
| API REST del sistema (HL7 FHIR R4). Autenticación: Authorization: Bearer <token>
| Los tokens los emite el administrador en Administración → API e integraciones.
*/
Route::prefix('v1/fhir')->middleware('throttle:60,1')->group(function () {
    Route::get('metadata', [FhirApiController::class, 'metadata'])->name('api.fhir.metadata');

    Route::middleware(['auth:sanctum', 'abilities:fhir:read'])->group(function () {
        Route::get('Patient', [FhirApiController::class, 'buscar'])->name('api.fhir.buscar');
        Route::get('Patient/{paciente}', [FhirApiController::class, 'paciente'])->whereNumber('paciente')->name('api.fhir.paciente');
        Route::get('Patient/{paciente}/$everything', [FhirApiController::class, 'todo'])->whereNumber('paciente')->name('api.fhir.todo');
        Route::get('Patient/{paciente}/{tipo}', [FhirApiController::class, 'recursos'])->whereNumber('paciente')->whereAlpha('tipo')->name('api.fhir.recursos');
    });
});
