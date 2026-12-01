{{-- DEF-007 (v1.1.0): un lote activo con fecha de vencimiento pasada se muestra como «Vencido (bloqueado)». --}}
@php($clases = ['activo' => 'badge-green', 'cuarentena' => 'badge-yellow', 'retirado' => 'badge-red', 'agotado' => 'badge-gray'])
@if ($lote->estado === 'activo' && $lote->estaVencido())
<span class="badge-red" title="No se puede dispensar: el lote está vencido">Vencido (bloqueado)</span>
@else
<span class="{{ $clases[$lote->estado] ?? 'badge-gray' }}">{{ \App\Models\Lot::ESTADOS[$lote->estado] ?? $lote->estado }}</span>
@endif
