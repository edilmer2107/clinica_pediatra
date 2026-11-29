@extends('layouts.app')
@section('title', 'API e integraciones')
@section('header', 'Administración · API e integraciones')

@section('content')
@if ($tokenNuevo)
    <div class="alert-warning mb-4">
        <p class="font-semibold">Token de acceso generado (cópielo ahora, no se volverá a mostrar):</p>
        <code class="mt-2 block rounded bg-white p-2 font-mono text-sm break-all select-all">{{ $tokenNuevo }}</code>
    </div>
@endif

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-3">
        <div class="card-header"><h2 class="card-title">APIs y servicios externos integrados</h2></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>API / servicio</th><th>Uso en el sistema</th><th>Autenticación</th><th>Estado</th></tr></thead>
                <tbody>
                @foreach ($apis as $api)
                    <tr>
                        <td class="font-medium">{{ $api['nombre'] }}<div class="font-mono text-xs text-slate-500">{{ $api['endpoint'] }}</div></td>
                        <td class="text-xs">{{ $api['uso'] }}</td>
                        <td class="text-xs">{{ $api['autenticacion'] }}</td>
                        <td class="whitespace-nowrap">@if ($api['activa']())<span class="badge-green">Activa</span>@else<span class="badge-gray">{{ $api['inactiva'] ?? 'Sin configurar' }}</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card lg:col-span-3">
        <div class="card-header"><h2 class="card-title">API REST propia (HL7 FHIR R4)</h2></div>
        <div class="card-body space-y-2 text-sm">
            <p>Base: <code class="text-xs">{{ url('/api/v1/fhir') }}</code></p>
            <ul class="list-disc pl-5 text-xs">
                <li><code>GET /metadata</code> (público)</li>
                <li><code>GET /Patient?identifier=&amp;name=</code></li>
                <li><code>GET /Patient/{id}</code></li>
                <li><code>GET /Patient/{id}/$everything</code></li>
                <li><code>GET /Patient/{id}/Observation | Immunization | Condition | MedicationRequest</code></li>
            </ul>
            <p class="text-xs text-slate-500">Cabecera: <code>Authorization: Bearer &lt;token&gt;</code>. Límite: 60 solicitudes por minuto. Cada consulta queda en la bitácora de auditoría.</p>
            <form method="POST" action="{{ route('api-tokens.store') }}" class="space-y-2 border-t border-slate-200 pt-3">@csrf
                <input name="nombre" required maxlength="60" placeholder="Nombre del sistema externo (ej. Laboratorio Andino)" class="form-input" aria-label="Nombre del token">
                <select name="dias" class="form-input" aria-label="Vigencia">@foreach ([1 => '1 día', 7 => '7 días', 30 => '30 días', 90 => '90 días'] as $d => $t)<option value="{{ $d }}" @selected($d === 30)>Vigencia: {{ $t }}</option>@endforeach</select>
                <button class="btn-primary w-full">Generar token de acceso</button>
            </form>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h2 class="card-title">Tokens de acceso emitidos</h2></div>
    <table class="table">
        <thead><tr><th>Nombre</th><th>Emitido por</th><th>Permisos</th><th>Creado</th><th>Último uso</th><th>Vence</th><th></th></tr></thead>
        <tbody>
        @forelse ($tokens as $t)
            <tr><td>{{ $t->name }}</td><td class="text-xs">{{ $t->tokenable?->name }}</td><td class="text-xs">{{ implode(', ', $t->abilities ?? []) }}</td><td>{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $t->last_used_at?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>@if ($t->expires_at)<span class="{{ $t->expires_at->isPast() ? 'badge-red' : 'badge-gray' }}">{{ $t->expires_at->format('d/m/Y') }}</span>@else — @endif</td>
                <td class="text-right"><form method="POST" action="{{ route('api-tokens.destroy', $t) }}" onsubmit="return confirm('¿Revocar este token?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Revocar</button></form></td></tr>
        @empty
            <tr><td colspan="7" class="py-6 text-center text-slate-500">No hay tokens emitidos.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
