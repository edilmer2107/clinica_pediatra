@extends('layouts.portal')
@section('title', 'Mis comprobantes')

@section('content')
<a href="{{ route('portal.index') }}" class="text-sm text-brand-700 hover:underline">← Mis hijos</a>
<h1 class="mb-1 text-xl font-bold">Mis comprobantes</h1>
<p class="mb-4 text-sm text-slate-600">Pague en línea con tarjeta de crédito o débito, Yape y otros medios a través de Mercado Pago. El pago se procesa en la página segura de Mercado Pago; la clínica no recibe ni guarda los datos de su tarjeta.</p>
@unless ($pasarela)<div class="alert-warning mb-4">El pago en línea no está disponible en este momento. Puede pagar en la caja de la clínica.</div>@endunless
<div class="card">
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Comprobante</th><th>Fecha</th><th>Paciente</th><th>Total</th><th>Saldo</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($facturas as $f)
                <tr>
                    <td class="font-mono text-xs">{{ $f->numero }}</td><td>{{ $f->fecha_emision->format('d/m/Y') }}</td><td>{{ $f->patient->nombre_completo }}</td>
                    <td>S/ {{ number_format($f->total, 2) }}</td><td class="font-semibold">S/ {{ number_format($f->saldo(), 2) }}</td>
                    <td><span class="{{ ['pendiente' => 'badge-yellow', 'parcial' => 'badge-blue', 'pagada' => 'badge-green'][$f->estado] ?? 'badge-gray' }}">{{ ucfirst($f->estado) }}</span>
                        @if ($p = $f->pagosEnLinea->first())<div class="text-xs text-slate-500">Último intento en línea: {{ \App\Models\OnlinePayment::ESTADOS[$p->estado] ?? $p->estado }}</div>@endif</td>
                    <td class="text-right">
                        @if ($pasarela && in_array($f->estado, ['pendiente', 'parcial']))
                            <form method="POST" action="{{ route('portal.pagar', $f) }}">@csrf<button class="btn-primary btn-sm">Pagar en línea</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center text-slate-500">No tiene comprobantes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
