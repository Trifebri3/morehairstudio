@props([
    'label' => null,
    'id' => null,
    'error' => null
])

@php
    $id = $id ?? 'select-' . uniqid();
    $selectClasses = 'bg-white border border-slate-300 text-slate-900 focus:border-[#0A3D91] focus:ring-2 focus:ring-[#0A3D91]/15';
@endphp

<div class="w-full">
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-medium text-slate-700 mb-1.5">{{ $label }}</label>
    @endif
    <select id="{{ $id }}" {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-xl text-sm transition duration-150 ' . $selectClasses . ($error ? ' border-rose-500 focus:border-rose-500 focus:ring-rose-500/15' : '')]) }}>
        {{ $slot }}
    </select>
    @if($error)
        <span class="block mt-1.5 text-xs text-rose-600 font-medium">{{ $error }}</span>
    @endif
</div>
