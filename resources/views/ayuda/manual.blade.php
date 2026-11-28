@extends('layouts.app')
@section('title', 'Manual de usuario')
@section('header', 'Manual de usuario')

@section('content')
<div class="mb-4 flex justify-end gap-2 no-print">
    <button onclick="window.print()" class="btn-secondary">Imprimir</button>
    <a href="{{ route('ayuda.pdf') }}" class="btn-primary">Descargar PDF</a>
</div>
<div class="card"><div class="card-body">@include('ayuda._contenido', ['pdf' => false])</div></div>
@endsection
@push('head')
@include('ayuda._estilos')
@endpush
