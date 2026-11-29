@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Panel de marca --}}
    <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-accent-600 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-white/10"></div>
        <div class="relative">@include('partials.marca', ['claro' => true, 'tamano' => 'h-12 w-12 rounded-xl bg-white p-1'])</div>
        <div class="relative max-w-md">
            <h2 class="text-3xl font-bold leading-tight">Cuidamos su crecimiento, paso a paso.</h2>
            <p class="mt-4 text-white/85">Historia clínica pediátrica, percentiles OMS, vacunación, farmacia y facturación integradas en un solo sistema seguro.</p>
            <ul class="mt-8 space-y-3 text-sm text-white/90">
                <li class="flex items-center gap-3"><x-icono nombre="grafico" clase="h-5 w-5" /> Curvas de crecimiento y alertas automáticas</li>
                <li class="flex items-center gap-3"><x-icono nombre="vacuna" clase="h-5 w-5" /> Calendario de vacunación con control de stock</li>
                <li class="flex items-center gap-3"><x-icono nombre="escudo" clase="h-5 w-5" /> Información protegida y auditada</li>
            </ul>
        </div>
        <p class="relative text-xs text-white/70">© {{ now()->year }} Clínica Pediátrica · Versión {{ config('clinica.version') }}</p>
    </div>

    {{-- Formulario --}}
    <div class="flex items-center justify-center bg-slate-50 p-6 lg:bg-white">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex flex-col items-center text-center lg:hidden">
                <img src="{{ asset('img/logo-128.png') }}" alt="Logotipo Clínica Pediátrica" class="h-20 w-20">
                <h1 class="mt-3 text-xl font-bold text-brand-900">Clínica Pediátrica</h1>
                <p class="text-sm text-accent-700">con Farmacia Integrada</p>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Bienvenido(a)</h2>
            <p class="mt-1 mb-6 text-sm text-slate-500">Ingrese con su cuenta del personal o del portal de tutores.</p>
            @include('partials.flash')
            <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
                @csrf
                <div>
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-input" required autofocus autocomplete="username" placeholder="usuario@correo.com">
                </div>
                <div>
                    <label for="password" class="form-label">Contraseña</label>
                    <input id="password" name="password" type="password" class="form-input" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-600"> Mantener la sesión iniciada
                </label>
                <button type="submit" class="btn-primary w-full py-2.5">Ingresar</button>
            </form>
            <p class="mt-8 flex items-center justify-center gap-1.5 text-center text-xs text-slate-400"><x-icono nombre="candado" clase="h-3.5 w-3.5" /> Conexión segura · Sus datos están protegidos (Ley N.° 29733)</p>
        </div>
    </div>
</div>
@endsection
