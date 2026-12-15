@extends('layouts.admin')

@section('page_title')
    Outlet Stylists Directory
@endsection

@section('content')
<div class="space-y-6">
    @if(session()->has('message'))
        <x-ui.alert variant="success">
            {{ session('message') }}
        </x-ui.alert>
    @endif

    <div class="glass-panel p-6 rounded-2xl bg-white border border-stone-200 shadow-sm space-y-4">
        <form method="GET" action="{{ route('outlet.stylists') }}" class="w-full md:max-w-xs">
            <x-ui.input placeholder="Search stylists by name..." name="search" value="{{ $search }}" onchange="this.form.submit()" />
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($stylists as $stylist)
                <div class="border border-stone-200 rounded-2xl p-5 bg-white shadow-sm flex flex-col justify-between space-y-4 hover:border-[#0A3D91] transition duration-200">
                    <div class="flex items-start space-x-4">
                        <img src="{{ $stylist->display_photo }}" alt="{{ $stylist->name }}" class="h-12 w-12 rounded-xl object-cover border border-stone-200 shadow-sm flex-shrink-0">
                        <div>
                            <h4 class="font-bold text-stone-900 text-sm uppercase tracking-tight font-display">{{ $stylist->name }}</h4>
                            <span class="text-[9px] text-[#0A3D91] uppercase font-extrabold tracking-wider block mt-0.5">{{ $stylist->specialization ?? 'General Stylist' }}</span>
                            <span class="text-xs text-amber-600 font-semibold inline-flex items-center gap-1 mt-1 tabular-nums">
                                <svg class="w-3.5 h-3.5 fill-amber-500 text-amber-500 shrink-0" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                {{ number_format($stylist->rating, 1) }} / 5.0
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-stone-500 text-[11px] leading-relaxed italic truncate-2-lines">
                            {{ $stylist->bio ?? 'No bio provided.' }}
                        </p>
                        
                        @if($stylist->leaves && $stylist->leaves->isNotEmpty())
                            <div class="space-y-1.5">
                                @foreach($stylist->leaves as $leave)
                                    <div class="flex items-center justify-between px-2.5 py-1.5 rounded-lg border {{ $leave->status === 'approved' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                                        <span class="text-[10px] font-bold uppercase tracking-wider">
                                            {{ $leave->status === 'approved' ? 'Cuti Disetujui' : 'Pengajuan Cuti' }}
                                        </span>
                                        <span class="text-[10px] font-mono font-semibold">
                                            {{ \Carbon\Carbon::parse($leave->start_date)->format('d M y') }} - {{ \Carbon\Carbon::parse($leave->end_date)->format('d M y') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-stone-100 flex justify-between items-center">
                        @if(in_array($stylist->status, ['pending_active', 'pending_inactive', 'pending_leave']))
                            <div class="flex flex-col space-y-2 w-full">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-semibold text-amber-600 font-sans">
                                        {{ $stylist->status === 'pending_active' ? 'Minta Aktif' : 'Minta Cuti' }}
                                    </span>
                                    <x-ui.badge variant="warning">Pending</x-ui.badge>
                                </div>
                                <div class="flex space-x-2 pt-1">
                                    <form method="POST" action="{{ route('outlet.stylists.approve', $stylist->id) }}" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full text-center justify-center bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] py-1.5 font-bold uppercase rounded-lg transition">
                                            Setuju
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('outlet.stylists.reject', $stylist->id) }}" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full text-center justify-center bg-rose-600 hover:bg-rose-700 text-white text-[10px] py-1.5 font-bold uppercase rounded-lg transition">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <x-ui.badge variant="{{ $stylist->status === 'active' ? 'success' : 'neutral' }}">
                                {{ $stylist->status === 'active' ? 'Active' : 'Inactive / Cuti' }}
                            </x-ui.badge>
                            
                            <form method="POST" action="{{ route('outlet.stylists.toggle', $stylist->id) }}">
                                @csrf
                                <x-ui.button variant="outline" size="sm" type="submit">
                                    Toggle Status
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 text-stone-400">
                    No stylists found matching query.
                </div>
            @endforelse
        </div>
        @if(method_exists($stylists, 'hasPages') && $stylists->hasPages())
            <div class="pt-4 border-t border-slate-100">
                {{ $stylists->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
