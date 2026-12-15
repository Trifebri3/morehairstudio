@props([
    'title' => null,
    'subtitle' => null
])

<div {{ $attributes->merge(['class' => 'w-full bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs hover:border-slate-300 transition-all duration-200']) }}>
    @if($title || $subtitle)
        <div class="mb-4 pb-3 border-b border-slate-100">
            @if($subtitle)
                <p class="text-xs font-medium text-slate-500">{{ $subtitle }}</p>
            @endif
            @if($title)
                <h3 class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums mt-0.5">{{ $title }}</h3>
            @endif
        </div>
    @endif

    <div class="text-sm text-slate-600">
        {{ $slot }}
    </div>
</div>
