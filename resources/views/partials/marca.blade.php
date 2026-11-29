{{-- Logotipo + nombre del sistema --}}
<span class="flex items-center gap-2.5">
    <img src="{{ asset('img/logo-128.png') }}" alt="Logotipo Clínica Pediátrica" class="{{ $tamano ?? 'h-10 w-10' }} shrink-0">
    <span class="leading-tight">
        <span class="block text-[15px] font-bold tracking-tight {{ $claro ?? false ? 'text-white' : 'text-brand-900' }}">Clínica Pediátrica</span>
        <span class="block text-[11px] font-medium {{ $claro ?? false ? 'text-white/75' : 'text-accent-700' }}">con Farmacia Integrada</span>
    </span>
</span>
