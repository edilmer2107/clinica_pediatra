<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal de tutores') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
<header class="no-print border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4">
        <a href="{{ route('portal.index') }}">@include('partials.marca')</a>
        <nav class="flex items-center gap-1 text-sm">
            <a href="{{ route('portal.index') }}" class="nav-link {{ request()->routeIs('portal.index', 'portal.hijo', 'portal.resultado') ? 'nav-link-active' : '' }}"><x-icono nombre="familia" clase="h-4 w-4" /><span class="hidden sm:inline">Mis hijos</span></a>
            <a href="{{ route('portal.comprobantes') }}" class="nav-link {{ request()->routeIs('portal.comprobantes') ? 'nav-link-active' : '' }}"><x-icono nombre="recibo" clase="h-4 w-4" /><span class="hidden sm:inline">Mis comprobantes</span></a>
            <a href="{{ route('portal.ayuda') }}" class="nav-link {{ request()->routeIs('portal.ayuda') ? 'nav-link-active' : '' }}"><x-icono nombre="libro" clase="h-4 w-4" /><span class="hidden sm:inline">Ayuda</span></a>
            <form method="POST" action="{{ route('logout') }}" class="ml-2">@csrf<button class="btn-secondary btn-sm" title="Cerrar sesión"><x-icono nombre="salir" clase="h-4 w-4" /><span class="hidden sm:inline">Salir</span></button></form>
        </nav>
    </div>
</header>
<main class="mx-auto max-w-6xl px-4 py-6">
    @include('partials.flash')
    @yield('content')
</main>
<footer class="no-print mt-8 border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500">© {{ now()->year }} Clínica Pediátrica · Portal de tutores · {{ auth()->user()->name }}</footer>
@stack('scripts')
</body>
</html>
