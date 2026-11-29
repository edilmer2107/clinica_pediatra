@extends('layouts.app')

@section('title', 'Panel principal')
@section('header', 'Panel principal')

@section('content')
@php
    $u = auth()->user();
    $tarjetas = [
        ['pacientes.ver', 'Pacientes registrados', $indicadores['pacientes'], 'nino', 'bg-brand-50 text-brand-600', null],
        ['citas.ver', 'Citas pendientes hoy', $indicadores['citas_hoy'], 'calendario', 'bg-accent-50 text-accent-700', null],
        ['ficha.ver', 'Alertas de crecimiento (30 días)', $indicadores['alertas_crecimiento'], 'alerta', 'bg-red-50 text-red-600', $indicadores['alertas_crecimiento'] ? 'text-red-600' : null],
        ['recetas.ver', 'Recetas por dispensar', $indicadores['recetas_pendientes'], 'receta', 'bg-violet-50 text-violet-600', null],
        ['inventario.ver', 'Lotes por vencer (≤ '.config('clinica.dias_alerta_vencimiento').' d)', $indicadores['lotes_por_vencer'], 'reloj', 'bg-amber-50 text-amber-600', 'text-amber-600'],
        ['inventario.ver', 'Lotes vencidos con stock', $indicadores['lotes_vencidos'], 'cajas', 'bg-red-50 text-red-600', $indicadores['lotes_vencidos'] ? 'text-red-600' : null],
        ['facturacion.ver', 'Cuentas por cobrar', 'S/ '.number_format($indicadores['por_cobrar'], 2), 'billete', 'bg-emerald-50 text-emerald-600', null],
    ];
@endphp
<div class="mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-brand-700 via-brand-600 to-accent-600 p-6 text-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-white/80">{{ ucfirst(now()->translatedFormat('l d \d\e F \d\e Y')) }}</p>
            <h2 class="mt-1 text-2xl font-bold">Hola, {{ $u->name }}</h2>
            <p class="mt-1 text-sm text-white/85">{{ $u->rolPrincipal() }} · Este es el resumen de la clínica para hoy.</p>
        </div>
        <img src="{{ asset('img/logo-128.png') }}" alt="" class="hidden h-20 w-20 rounded-2xl bg-white p-2 sm:block">
    </div>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($tarjetas as [$permiso, $etiqueta, $valor, $icono, $colorIcono, $colorValor])
        @can($permiso)
            <div class="stat">
                <span class="stat-icon {{ $colorIcono }}"><x-icono :nombre="$icono" clase="h-5 w-5" /></span>
                <div class="min-w-0"><div class="stat-label">{{ $etiqueta }}</div><div class="stat-value {{ $colorValor }}">{{ $valor }}</div></div>
            </div>
        @endcan
    @endforeach
</div>

@if ($proximasCitas->isNotEmpty())
<div class="card mt-6">
    <div class="card-header"><h2 class="card-title">Próximas citas</h2>@can('citas.ver')<a href="{{ route('citas.index') }}" class="btn-secondary btn-sm">Ver agenda</a>@endcan</div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Fecha y hora</th><th>Paciente</th><th>Médico</th><th>Modalidad</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($proximasCitas as $cita)
                <tr>
                    <td class="font-medium">{{ $cita->fecha_hora->format('d/m/Y H:i') }}</td>
                    <td>{{ $cita->patient->nombre_completo }}</td>
                    <td>{{ $cita->doctor->name }}</td>
                    <td><span class="{{ $cita->modalidad === 'telemedicina' ? 'badge-blue' : 'badge-gray' }}">{{ ucfirst($cita->modalidad) }}</span></td>
                    <td><span class="badge-green">{{ \App\Models\Appointment::ESTADOS[$cita->estado] }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
