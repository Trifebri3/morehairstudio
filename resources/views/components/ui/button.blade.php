@props([
    'variant' => 'primary', // primary, secondary, outline, danger
    'size' => 'md', // sm, md, lg
    'type' => 'button'
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-1.5 font-semibold rounded-xl transition-all duration-150 select-none focus:outline-none focus:ring-2 focus:ring-offset-1';

    $variants = [
        'primary'   => 'bg-[#0A3D91] hover:bg-[#082f70] text-white shadow-xs focus:ring-[#0A3D91]/40 border border-transparent',
        'secondary' => 'bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 focus:ring-slate-300',
        'outline'   => 'bg-white border border-slate-300 hover:border-slate-400 hover:bg-slate-50 text-slate-700 focus:ring-slate-300',
        'danger'    => 'bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 focus:ring-rose-300',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-xs sm:text-sm',
        'lg' => 'px-6 py-3 text-sm',
    ];

    $classes = $baseClasses . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</button>
