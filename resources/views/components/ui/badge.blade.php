@props([
    'variant' => 'neutral' // primary, success, warning, danger, info, neutral
])

@php
    $variants = [
        'primary' => 'bg-blue-50 text-[#0A3D91] border border-blue-200',
        'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-800 border border-amber-200',
        'danger'  => 'bg-rose-50 text-rose-700 border border-rose-200',
        'info'    => 'bg-sky-50 text-sky-700 border border-sky-200',
        'neutral' => 'bg-slate-100 text-slate-700 border border-slate-200',
    ];

    $classes = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize ' . ($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
