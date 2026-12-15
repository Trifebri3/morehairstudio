@extends('layouts.admin')

@section('page_title')
    CRM Customer Intelligence
@endsection

@section('content')
<div class="font-sans">
    <!-- Top Summary Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <!-- Card 1: Total Customers -->
        <div class="bg-white border border-stone-200 p-5 rounded-2xl shadow-sm">
            <span class="text-xxs text-stone-400 font-bold uppercase tracking-wider block">Total Customer</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-display font-black text-stone-900">{{ $totalCustomers }}</span>
                <span class="text-xxs font-bold text-emerald-600">Aktif</span>
            </div>
            <p class="text-[10px] text-stone-500 mt-1">Total customer terekam dalam segmen terpilih.</p>
        </div>

        <!-- Card 2: New Customers -->
        <div class="bg-white border border-stone-200 p-5 rounded-2xl shadow-sm">
            <span class="text-xxs text-stone-400 font-bold uppercase tracking-wider block">Customer Baru (30 Hari)</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-display font-black text-stone-950">{{ $newCustomers }}</span>
                <span class="text-xxs font-bold text-blue-600">Registrasi</span>
            </div>
            <p class="text-[10px] text-stone-500 mt-1">Registrasi customer baru 30 hari terakhir.</p>
        </div>

        <!-- Card 3: Repeat Customer Rate -->
        <div class="bg-white border border-stone-200 p-5 rounded-2xl shadow-sm">
            <span class="text-xxs text-stone-400 font-bold uppercase tracking-wider block">Repeat Order Rate</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-display font-black text-stone-900">{{ $repeatRate }}%</span>
                <span class="text-xxs font-bold text-indigo-600">Kunjungan</span>
            </div>
            <p class="text-[10px] text-stone-500 mt-1">Customer dengan minimal 2 kali kunjungan/transaksi.</p>
        </div>

        <!-- Card 4: Average spending -->
        <div class="bg-white border border-stone-200 p-5 rounded-2xl shadow-sm">
            <span class="text-xxs text-stone-400 font-bold uppercase tracking-wider block">Rata-rata Belanja</span>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-lg font-black text-stone-900">Rp {{ number_format($avgSpending, 0, ',', '.') }}</span>
            </div>
            <p class="text-[10px] text-stone-500 mt-1">Rata-rata belanja per customer (bookings + POS).</p>
        </div>
    </div>

    <!-- Segmentation Alerts Block -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">
        <div class="bg-emerald-50/50 border border-emerald-100 p-3.5 rounded-xl flex justify-between items-center text-xs">
            <span class="font-medium text-emerald-800">Active</span>
            <span class="font-mono font-bold text-emerald-900 bg-emerald-100 px-2 py-0.5 rounded">{{ $activeCount }}</span>
        </div>
        <div class="bg-stone-50 border border-stone-200 p-3.5 rounded-xl flex justify-between items-center text-xs">
            <span class="font-medium text-stone-700">Inactive</span>
            <span class="font-mono font-bold text-stone-900 bg-stone-200 px-2 py-0.5 rounded">{{ $inactiveCount }}</span>
        </div>
        <div class="bg-amber-50 border border-amber-200 p-3.5 rounded-xl flex justify-between items-center text-xs">
            <span class="font-medium text-amber-800">At Risk</span>
            <span class="font-mono font-bold text-amber-900 bg-amber-200 px-2 py-0.5 rounded">{{ $atRiskCount }}</span>
        </div>
        <div class="bg-red-50 border border-red-200 p-3.5 rounded-xl flex justify-between items-center text-xs">
            <span class="font-medium text-red-800">Lost</span>
            <span class="font-mono font-bold text-red-900 bg-red-200 px-2 py-0.5 rounded">{{ $lostCount }}</span>
        </div>
    </div>

    <!-- Peringkat Saluran Akuisisi & Rujukan (Darimana Tahu MORE) -->
    <div class="bg-white border border-stone-200 p-6 rounded-3xl shadow-sm mb-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5 pb-3 border-b border-stone-100">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0A3D91]"></span>
                    <h3 class="font-black text-stone-900 text-sm uppercase tracking-wider font-display">
                        Peringkat Saluran Rujukan (Dari Mana Tahu MORE)
                    </h3>
                </div>
                <p class="text-xxs text-stone-500 mt-0.5">
                    Urutan saluran promosi yang paling banyak mendatangkan customer (klik saluran untuk menyaring data customer di bawah).
                </p>
            </div>
            @if(isset($referralStats['top_source']) && $referralStats['top_source'] && $referralStats['total'] > 0)
                <div class="px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    <span>Paling Banyak:</span>
                    <span class="font-extrabold text-stone-900 underline decoration-amber-400">{{ $referralStats['top_source']['channel'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-amber-200/80 text-amber-950 font-mono text-[10px]">
                        {{ $referralStats['top_source']['count'] }} ({{ $referralStats['top_source']['percentage'] }}%)
                    </span>
                </div>
            @else
                <div class="px-3 py-1 rounded-xl bg-stone-50 border border-stone-200 text-stone-500 text-xs font-medium flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#0A3D91] animate-pulse"></span>
                    <span>Menunggu data survei dari reservasi baru</span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3">
            @foreach($referralStats['rankings'] as $ref)
                @php
                    $isActiveFilter = request('filterSource') === $ref['channel'];
                @endphp
                <a href="{{ route('admin.crm', array_merge(request()->query(), ['filterSource' => $isActiveFilter ? '' : $ref['channel']])) }}"
                   class="block p-3 rounded-2xl border transition-all duration-200 text-left group {{ $isActiveFilter ? 'border-[#0A3D91] bg-blue-50/50 ring-2 ring-blue-500/20' : ($ref['is_top'] ? 'border-amber-300 bg-amber-50/20 hover:bg-amber-50/40 shadow-xs' : 'border-stone-200 bg-stone-50/30 hover:bg-white') }}">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-black font-mono {{ $ref['is_top'] ? 'bg-amber-400 text-stone-900 shadow-2xs' : ($ref['rank'] === 2 ? 'bg-stone-300 text-stone-800' : 'bg-stone-200 text-stone-600') }}">
                            #{{ $ref['rank'] }}
                        </span>
                        <span class="w-6 h-6 rounded-lg border flex items-center justify-center {{ $ref['styling']['icon_color'] ?? 'text-slate-600 bg-white border-slate-200' }}">
                            <x-ui.channel-icon :name="$ref['styling']['icon'] ?? 'tag'" class="w-3.5 h-3.5" />
                        </span>
                    </div>

                    <span class="text-xs font-bold text-stone-800 block truncate group-hover:text-[#0A3D91] transition" title="{{ $ref['channel'] }}">
                        {{ $ref['channel'] }}
                    </span>

                    <div class="flex items-center justify-between text-[10px] text-stone-500 font-mono mt-1">
                        <span class="font-bold text-stone-900">{{ $ref['count'] }} order</span>
                        <span>{{ $ref['percentage'] }}%</span>
                    </div>

                    <div class="w-full bg-stone-100 h-1.5 rounded-full overflow-hidden mt-1.5">
                        <div class="h-full rounded-full transition-all duration-500 {{ $ref['is_top'] ? 'bg-amber-500' : ($ref['styling']['bar'] ?? 'bg-[#0A3D91]') }}" style="width: {{ max(4, $ref['percentage']) }}%"></div>
                    </div>
                </a>
            @endforeach
        </div>

        @if(!empty($referralStats['custom_details']))
            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider">Isian Khusus 'Lainnya':</span>
                @foreach($referralStats['custom_details'] as $ctxt => $cnt)
                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 border border-stone-200">
                        {{ $ctxt }} <strong class="text-stone-900 font-mono">({{ $cnt }})</strong>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Filters & Actions Header -->
    <form method="GET" action="{{ route('admin.crm') }}" id="crm-filter-form" class="bg-white border border-stone-200 p-6 rounded-3xl shadow-sm mb-8 space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h3 class="font-black text-stone-900 text-sm uppercase tracking-wider font-display">CRM Intelligence Filters</h3>
                <p class="text-xxs text-stone-500 mt-0.5">Saring segmentasi database customer untuk kampanye pemasaran atau ekspor laporan.</p>
            </div>
            <a href="{{ route('admin.crm.export', request()->query()) }}" class="h-9 px-5 text-xxs font-bold uppercase tracking-wider bg-[#0A3D91] text-white hover:bg-blue-800 transition shadow-sm rounded-xl flex items-center justify-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Unduh Laporan Excel
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
            <!-- Filter Outlet -->
            <div>
                <label class="block text-[10px] uppercase font-bold text-stone-400 mb-1">Scope Outlet</label>
                <select name="filterOutlet" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-9 px-3 text-stone-770" {{ auth()->user()->role === 'outlet_admin' ? 'disabled' : '' }}>
                    <option value="">Semua Outlet</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ $filterOutlet == $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Source -->
            <div>
                <label class="block text-[10px] uppercase font-bold text-stone-400 mb-1">Saluran Akuisisi</label>
                <select name="filterSource" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-9 px-3 text-stone-770">
                    <option value="">Semua Rujukan</option>
                    @foreach(['Website', 'WhatsApp', 'Instagram', 'IG Capters', 'TikTok', 'Google', 'Google Maps', 'Kabar / Teman', 'Referral', 'Walk-in', 'Friend / Family', 'Offline Campaign', 'Event', 'Advertisement', 'Existing Customer', 'Other'] as $src)
                        <option value="{{ $src }}" {{ $filterSource === $src ? 'selected' : '' }}>{{ $src }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Segment RFM -->
            <div>
                <label class="block text-[10px] uppercase font-bold text-stone-400 mb-1">Segmen RFM</label>
                <select name="filterSegment" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-9 px-3 text-stone-770">
                    <option value="">Semua Segmen</option>
                    @foreach(['Champions', 'Loyal Customers', 'Potential Loyalists', 'New Customers', 'Promising', 'At Risk', 'Need Attention', 'Lost Customers'] as $seg)
                        <option value="{{ $seg }}" {{ $filterSegment === $seg ? 'selected' : '' }}>{{ $seg }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Date From -->
            <div>
                <label class="block text-[10px] uppercase font-bold text-stone-400 mb-1">Daftar Dari</label>
                <input type="date" name="dateFrom" value="{{ $dateFrom }}" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-9 px-3 text-stone-770" />
            </div>

            <!-- Date To -->
            <div>
                <label class="block text-[10px] uppercase font-bold text-stone-400 mb-1">Daftar Sampai</label>
                <input type="date" name="dateTo" value="{{ $dateTo }}" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-9 px-3 text-stone-770" />
            </div>
        </div>
    </form>

    <!-- Main CRM Workplace -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left: Search & Filtered Customer List -->
        <div class="lg:col-span-1 space-y-4">
            <div class="bg-white border border-stone-200 p-6 rounded-3xl shadow-sm">
                <div class="mb-4">
                    <input type="text" name="search" form="crm-filter-form" value="{{ $search }}" placeholder="Cari Nama / Kode / Telepon..." class="w-full text-xs rounded-xl border-stone-200 bg-stone-50/50 h-10 px-4 text-stone-750 placeholder-stone-400 focus:border-[#0A3D91] transition" />
                </div>

                <div class="space-y-2.5 overflow-y-auto max-h-[550px] pr-1.5">
                    @forelse($customerList as $cust)
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['customer_id' => $cust->id])) }}" class="block p-4 rounded-2xl border transition {{ $selectedCustomerId == $cust->id ? 'border-[#0A3D91] bg-blue-50/30' : 'border-stone-150 hover:border-stone-300 bg-stone-50/20' }}">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-bold text-xs text-stone-900 font-display">{{ $cust->name }}</h4>
                                    <span class="text-[10px] text-stone-400 font-mono mt-0.5 block">{{ $cust->customer_code }}</span>
                                </div>
                                <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded text-[9px] font-black uppercase font-mono">{{ $cust->rfm_segment }}</span>
                            </div>
                            
                            <div class="mt-3 flex justify-between items-center text-[10px] text-stone-500 font-mono">
                                <span>TELP: {{ $cust->phone }}</span>
                                <span class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded font-bold font-sans">Loyalty: {{ $cust->loyalty_points }} pts</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-stone-400 text-xs py-8 text-center select-none">Tidak ada customer yang sesuai dengan filter.</p>
                    @endforelse
                </div>
                @if(method_exists($customerList, 'hasPages') && $customerList->hasPages())
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        {{ $customerList->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: Detail Customer Profiler & Activity Timeline -->
        <div class="lg:col-span-2">
            @if(!$selectedCustomer)
                <div class="bg-white border border-stone-200 p-12 rounded-3xl shadow-sm text-center flex flex-col items-center justify-center min-h-[480px]">
                    <div class="h-16 w-16 bg-stone-50 border border-stone-200 text-[#0A3D91] rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-black text-stone-900 uppercase tracking-tight font-display">Customer Profiler & Timeline</h3>
                    <p class="text-xs text-stone-500 mt-2 max-w-sm">
                        Silakan ketuk salah satu nama di daftar sebelah kiri untuk memuat detail biodata lengkap, segmen nilai RFM, riwayat pengeluaran, serta audit timeline aktivitas digital.
                    </p>
                </div>
            @else
                <div class="bg-white border border-stone-200 p-8 rounded-3xl shadow-sm space-y-8">
                    <!-- Customer header -->
                    <div class="flex flex-col sm:flex-row justify-between items-start gap-4 border-b border-stone-150 pb-6">
                        <div>
                            <span class="text-[10px] text-amber-600 font-black uppercase tracking-wider block font-mono">{{ $selectedCustomer->customer_code }}</span>
                            <h2 class="text-2xl font-display font-black text-stone-900 mt-0.5">{{ $selectedCustomer->name }}</h2>
                            <div class="flex flex-wrap gap-x-4 gap-y-2 mt-2.5 text-xxs font-mono text-stone-500">
                                <span>TELP: {{ $selectedCustomer->phone }}</span>
                                @if($selectedCustomer->email)
                                    <span>EMAIL: {{ $selectedCustomer->email }}</span>
                                @endif
                                <span>GENDER: {{ ucfirst($selectedCustomer->gender ?: 'Guest') }}</span>
                                @if($selectedCustomer->birth_date)
                                    <span>LAHIR: {{ $selectedCustomer->birth_date->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <span class="px-3 py-1 bg-blue-50 text-blue-700 text-xs font-black rounded-full uppercase tracking-wider font-mono shadow-xs">{{ $selectedCustomer->rfm['segment'] }} ({{ $selectedCustomer->rfm['rfm_code'] }})</span>
                            <span class="text-xxs font-mono text-stone-400">Daftar: {{ $selectedCustomer->created_at->format('d M Y H:i') }}</span>
                        </div>
                    </div>

                    <!-- Derived Behavior Analytics -->
                    <div class="space-y-4">
                        <h4 class="text-[10px] uppercase tracking-widest text-[#0A3D91] font-extrabold font-display">Derived Behavior Analytics</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div class="bg-stone-50 p-4 rounded-2xl border">
                                <span class="text-[10px] text-stone-400 font-bold block">Total Kunjungan</span>
                                <span class="text-lg font-black text-stone-900 block mt-1">{{ $selectedCustomer->behavior['total_visits'] }} Kali</span>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border">
                                <span class="text-[10px] text-stone-400 font-bold block">Total Belanja</span>
                                <span class="text-lg font-black text-emerald-600 block mt-1">Rp {{ number_format($selectedCustomer->behavior['total_spending'], 0, ',', '.') }}</span>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border">
                                <span class="text-[10px] text-stone-400 font-bold block">Rata-rata Transaksi</span>
                                <span class="text-lg font-black text-[#0A3D91] block mt-1">Rp {{ number_format($selectedCustomer->behavior['average_spending'], 0, ',', '.') }}</span>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border">
                                <span class="text-[10px] text-stone-400 font-bold block">Loyalty Points</span>
                                <span class="text-lg font-black text-amber-600 block mt-1 font-mono">{{ $selectedCustomer->loyalty_points }} pts</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                            <div class="bg-stone-50 p-4 rounded-2xl border text-xxs space-y-1 text-stone-700">
                                <span class="text-[10px] text-stone-400 font-bold uppercase tracking-wider block mb-1">Preferences</span>
                                <div><strong>Favorite Studio:</strong> {{ $selectedCustomer->behavior['favorite_outlet'] }}</div>
                                <div><strong>Favorite Stylist:</strong> {{ $selectedCustomer->behavior['favorite_stylist'] }}</div>
                                <div><strong>Favorite Service:</strong> {{ $selectedCustomer->behavior['favorite_service'] }}</div>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border text-xxs space-y-1 text-stone-700">
                                <span class="text-[10px] text-stone-400 font-bold uppercase tracking-wider block mb-1">Kehadiran (Booking)</span>
                                <div><strong>Total Reservasi:</strong> {{ $selectedCustomer->behavior['total_bookings'] }}</div>
                                <div><strong>Tingkat Selesai:</strong> {{ $selectedCustomer->behavior['completion_rate'] }}%</div>
                                <div><strong>No Show Rate:</strong> {{ $selectedCustomer->behavior['no_show_rate'] }}%</div>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border text-xxs space-y-1 text-stone-700">
                                <span class="text-[10px] text-stone-400 font-bold uppercase tracking-wider block mb-1">Informasi Rujukan</span>
                                <div><strong>Rujukan Pertama:</strong> {{ $selectedCustomer->first_acquisition_source }}</div>
                                <div><strong>Rujukan Terbaru:</strong> {{ $selectedCustomer->latest_acquisition_source }}</div>
                                @if($selectedCustomer->address)
                                    <div class="truncate"><strong>Alamat:</strong> {{ $selectedCustomer->address }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Customer Timeline -->
                    <div class="space-y-6 pt-4 border-t">
                        <h4 class="text-[10px] uppercase tracking-widest text-[#0A3D91] font-extrabold flex items-center gap-1 font-display">
                            <span class="w-1.5 h-1.5 bg-[#0A3D91] rounded-full"></span>
                            Customer Timeline & Action Logs
                        </h4>

                        <div class="relative border-l border-stone-200 pl-6 ml-3 space-y-6">
                            @forelse($timeline as $act)
                                <div class="relative">
                                    <!-- Bullet node -->
                                    <span class="absolute -left-[31px] top-1 flex items-center justify-center w-4 h-4 rounded-full border-2 border-white {{ $act->event_type === 'transaction_created' ? 'bg-emerald-500' : ($act->event_type === 'booking_created' ? 'bg-blue-500' : 'bg-stone-500') }}"></span>

                                    <div class="bg-stone-50/50 border p-4 rounded-2xl space-y-2 text-xxs">
                                        <div class="flex justify-between items-center">
                                            <span class="font-black uppercase tracking-wider text-stone-750">{{ str_replace('_', ' ', $act->event_type) }}</span>
                                            <span class="font-mono text-stone-400">{{ \Carbon\Carbon::parse($act->event_date)->format('d/m/Y H:i') }}</span>
                                        </div>
                                        
                                        @if($act->metadata)
                                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-stone-500 font-mono">
                                                @foreach((array)$act->metadata as $mKey => $mVal)
                                                    @if(is_array($mVal))
                                                        <div class="col-span-2"><strong>{{ $mKey }}:</strong> {{ json_encode($mVal) }}</div>
                                                    @else
                                                        <div><strong>{{ $mKey }}:</strong> {{ $mVal }}</div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="text-[10px] text-stone-400">Sumber: {{ ucfirst($act->source) }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-stone-400 text-xxs py-4 pl-4 select-none">Belum ada aktivitas tercatat untuk pelanggan ini.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
