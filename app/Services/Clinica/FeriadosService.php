<?php

namespace App\Services\Clinica;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Feriados nacionales del Perú desde la API pública Nager.Date (sin clave).
 * La respuesta se guarda en caché 24 horas por año. Si la API no responde,
 * el sistema no bloquea la agenda (degradación controlada) y lo registra en el log.
 */
class FeriadosService
{
    /** @return array<string, string> fecha (Y-m-d) => nombre del feriado */
    public function delAnio(int $anio): array
    {
        if (! config('clinica.feriados.habilitado')) {
            return [];
        }

        $clave = "feriados_pe_{$anio}";
        if (Cache::has($clave)) {
            return Cache::get($clave);
        }

        try {
            $respuesta = Http::timeout(8)->acceptJson()
                ->get(str_replace('{anio}', (string) $anio, config('clinica.feriados.url')));

            if (! $respuesta->successful() || ! is_array($respuesta->json())) {
                Log::warning("API de feriados respondió HTTP {$respuesta->status()}");

                return [];
            }

            $feriados = collect($respuesta->json())
                ->filter(fn ($f) => isset($f['date'], $f['localName']) && ($f['global'] ?? true))
                ->mapWithKeys(fn ($f) => [$f['date'] => $f['localName']])
                ->all();

            Cache::put($clave, $feriados, now()->addDay());

            return $feriados;
        } catch (\Throwable $e) {
            Log::warning('API de feriados no disponible: '.$e->getMessage());

            return [];
        }
    }

    public function nombre(Carbon $fecha): ?string
    {
        return $this->delAnio((int) $fecha->year)[$fecha->toDateString()] ?? null;
    }
}
