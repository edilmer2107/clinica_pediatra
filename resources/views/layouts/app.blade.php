<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased" x-data="{ menu: false }">
@php($menu = require resource_path('views/partials/menu.php'))
@php($usuario = auth()->user())
<div class="flex min-h-screen">
    {{-- Fondo oscuro del menú en móviles --}}
    <div class="no-print fixed inset-0 z-20 bg-slate-900/40 lg:hidden" x-show="menu" x-cloak @click="menu = false"></div>

    {{-- Menú lateral --}}
    <aside class="no-print fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
           :class="menu && 'translate-x-0'">
        <a href="{{ route('dashboard') }}" class="flex h-16 shrink-0 items-center border-b border-slate-100 px-5">@include('partials.marca')</a>
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            @foreach ($menu as $seccion => $items)
                @php($visibles = collect($items)->filter(fn ($i) => Route::has($i[1]) && ($i[2] === null || $usuario->can($i[2]))))
                @if ($visibles->isNotEmpty())
                    <div class="nav-section">{{ $seccion }}</div>
                    @foreach ($visibles as [$etiqueta, $ruta, $permiso, $patron, $icono])
                        @php($activo = request()->routeIs($patron))
                        <a href="{{ route($ruta) }}" class="nav-link {{ $activo ? 'nav-link-active' : '' }}" @if ($activo) aria-current="page" @endif>
                            <x-icono :nombre="$icono" clase="h-[18px] w-[18px] {{ $activo ? 'text-brand-600' : 'text-slate-400' }}" />
                            {{ $etiqueta }}
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-slate-100 px-5 py-3 text-[11px] text-slate-400">Versión {{ config('clinica.version') }} · {{ now()->year }}</div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Barra superior --}}
        <header class="no-print sticky top-0 z-10 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" class="btn-secondary btn-sm lg:hidden" @click="menu = !menu" aria-label="Abrir menú"><x-icono nombre="menu" clase="h-5 w-5" /></button>
                <h1 class="truncate text-lg font-semibold text-slate-900">@yield('header', 'Panel principal')</h1>
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden items-center gap-3 sm:flex">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr(preg_replace('/^(Dra?\.|Lic\.|Q\.F\.)\s*/u', '', $usuario->name), 0, 1)) }}</span>
                    <div class="text-right leading-tight">
                        <div class="text-sm font-semibold text-slate-800">{{ $usuario->name }}</div>
                        <div class="text-xs text-slate-500">{{ $usuario->rolPrincipal() }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm" title="Cerrar sesión"><x-icono nombre="salir" clase="h-4 w-4" /><span class="hidden sm:inline">Salir</span></button>
                </form>
            </div>
        </header>

        <main class="print-full flex-1 px-4 py-6 lg:px-8">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="no-print border-t border-slate-200 bg-white px-8 py-3 text-xs text-slate-500">
            © {{ now()->year }} {{ config('app.name') }} con Farmacia Integrada · Versión {{ config('clinica.version') }}
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
