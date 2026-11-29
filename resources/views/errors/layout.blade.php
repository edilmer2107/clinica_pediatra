<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('codigo') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-4 text-slate-800">
    <div class="card w-full max-w-md text-center"><div class="card-body py-10">
        <img src="{{ asset('img/logo-128.png') }}" alt="Logotipo Clínica Pediátrica" class="mx-auto h-16 w-16">
        <div class="mt-4 text-5xl font-bold tracking-tight text-brand-600">@yield('codigo')</div>
        <h1 class="mt-2 text-lg font-semibold">@yield('titulo')</h1>
        <p class="mt-2 text-sm text-slate-600">@yield('mensaje')</p>
        <a href="{{ url('/') }}" class="btn-primary mt-6">Volver al inicio</a>
    </div></div>
</body>
</html>
