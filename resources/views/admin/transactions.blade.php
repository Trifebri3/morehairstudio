@extends('layouts.admin')

@section('page_title')
    Riwayat Transaksi &amp; Tracking End-to-End
@endsection

@section('content')
@php
    $isOutletPortal = auth()->user()->role === 'outlet_admin';
    $transactionsRoute = $isOutletPortal ? 'outlet.transactions' : 'admin.transactions';
    $sendWaRouteName = $isOutletPortal ? 'outlet.transactions.booking.send-wa' : 'admin.transactions.booking.send-wa';
    $lifecycleRouteName = $isOutletPortal ? 'outlet.transactions.booking.lifecycle' : 'admin.transactions.booking.lifecycle';

    $statusLabels = [
        'pending' => ['label' => 'Menunggu', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'checked_in' => ['label' => 'Sedang Dilayani', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'pending_completion_approval' => ['label' => 'Tunggu Persetujuan', 'class' => 'bg-purple-50 text-purple-700 border-purple-200'],
        'completed' => ['label' => 'Selesai', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'expired' => ['label' => 'Hangus / No-Show', 'class' => 'bg-stone-100 text-stone-600 border-stone-200'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-red-50 text-red-700 border-red-200'],
    ];

    $paymentLabels = [
        'manual' => 'Bayar di Studio',
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer Bank',
        'ewallet' => 'E-Wallet',
        'midtrans' => 'Online (Midtrans)',
        'gateway' => 'Payment Gateway',
    ];
@endphp

<div class="space-y-6 font-sans">
    {{-- Live AJAX Toast Container --}}
    <div id="wa-toast" class="hidden fixed bottom-5 right-5 z-50 max-w-sm rounded-xl border px-4 py-3 text-xs font-semibold shadow-lg transition-all"></div>

    @if(session()->has('message'))
        <x-ui.alert variant="success">
            {{ session('message') }}
        </x-ui.alert>
    @endif
    @if(session()->has('error'))
        <x-ui.alert variant="danger">
            {{ session('error') }}
        </x-ui.alert>
    @endif

    {{-- Header & Tab Switcher --}}
    <div class="bg-white border border-stone-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-stone-900 tracking-tight">Riwayat Transaksi &amp; Tracking End-to-End</h2>
                <p class="text-xs text-stone-500 mt-1">
                    Pantau seluruh perjalanan order dari awal pemesanan, jam check-in, jam selesai, pembayaran, hingga status pengiriman 3 chat WhatsApp pelanggan (Tiket, Konfirmasi, Terima Kasih).
                </p>
            </div>

            <div class="inline-flex items-center p-1 bg-stone-100 rounded-xl border border-stone-200 self-start">
                <a href="{{ route($transactionsRoute, array_merge(request()->except(['bookings_page', 'pos_page', 'view_booking', 'view_tx']), ['tab' => 'bookings'])) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 {{ $activeTab === 'bookings' ? 'bg-white text-stone-900 shadow-2xs' : 'text-stone-600 hover:text-stone-900' }}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Order &amp; Booking ({{ number_format($kpiSummary['total_orders']) }})</span>
                </a>
                <a href="{{ route($transactionsRoute, array_merge(request()->except(['bookings_page', 'pos_page', 'view_booking', 'view_tx']), ['tab' => 'pos'])) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 {{ $activeTab === 'pos' ? 'bg-white text-stone-900 shadow-2xs' : 'text-stone-600 hover:text-stone-900' }}">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                    <span>Struk POS Kasir ({{ number_format($posCount) }})</span>
                </a>
            </div>
        </div>

        {{-- KPI Summary Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rounded-xl border border-stone-200 bg-stone-50/70 p-4">
                <p class="text-[11px] font-semibold text-stone-500">Total Riwayat Order</p>
                <p class="text-2xl font-bold text-stone-900 mt-1 tabular-nums">{{ number_format($kpiSummary['total_orders']) }}</p>
                <p class="text-[11px] text-stone-500 mt-0.5">Order online &amp; walk-in sesuai filter</p>
            </div>
            <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/50 p-4">
                <p class="text-[11px] font-semibold text-emerald-700">Pendapatan Order Selesai</p>
                <p class="text-2xl font-bold text-emerald-900 mt-1 tabular-nums">Rp {{ number_format($kpiSummary['completed_revenue'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-emerald-700/80 mt-0.5">{{ number_format($kpiSummary['completed_orders']) }} layanan tuntas terbayar</p>
            </div>
            <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/50 p-4">
                <p class="text-[11px] font-semibold text-indigo-700">Sedang Check-In / Dilayani</p>
                <p class="text-2xl font-bold text-indigo-900 mt-1 tabular-nums">{{ number_format($kpiSummary['checked_in_orders']) }}</p>
                <p class="text-[11px] text-indigo-700/80 mt-0.5">Rekaman waktu check-in aktif</p>
            </div>
            <div class="rounded-xl border border-blue-200/80 bg-blue-50/50 p-4">
                <p class="text-[11px] font-semibold text-blue-700">Kontrol 3 Tahap Chat WA</p>
                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-stone-700 border border-blue-200">1. Tiket</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-stone-700 border border-blue-200">2. Konfirmasi</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-stone-700 border border-blue-200">3. Terima Kasih</span>
                </div>
                <p class="text-[11px] text-blue-700/80 mt-1.5">Klik tombol pada baris untuk kirim instan</p>
            </div>
        </div>

        {{-- Filter Form --}}
        <form method="GET" action="{{ route($transactionsRoute) }}" id="transactions-filter-form" class="pt-2 border-t border-stone-100">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-stone-500 mb-1">Cari Kode / Pelanggan / HP / Stylist</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Contoh: MORE-2612... atau nama klien" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-3 text-stone-800 placeholder-stone-400 focus:border-[#0A3D91] focus:bg-white transition" />
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-stone-500 mb-1">Cabang Outlet</label>
                    <select name="filterOutlet" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-3 text-stone-700" {{ $isOutletPortal ? 'disabled' : '' }}>
                        <option value="">Semua Outlet</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}" {{ $filterOutlet == $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if($activeTab === 'bookings')
                <div>
                    <label class="block text-[11px] font-semibold text-stone-500 mb-1">Status Order</label>
                    <select name="filterStatus" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-3 text-stone-700">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ $filterStatus === 'pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="confirmed" {{ $filterStatus === 'confirmed' ? 'selected' : '' }}>Terkonfirmasi</option>
                        <option value="checked_in" {{ $filterStatus === 'checked_in' ? 'selected' : '' }}>Sedang Dilayani</option>
                        <option value="pending_completion_approval" {{ $filterStatus === 'pending_completion_approval' ? 'selected' : '' }}>Tunggu Persetujuan</option>
                        <option value="completed" {{ $filterStatus === 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="expired" {{ $filterStatus === 'expired' ? 'selected' : '' }}>Hangus / No-Show</option>
                        <option value="cancelled" {{ $filterStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                @else
                <div>
                    <label class="block text-[11px] font-semibold text-stone-500 mb-1">Metode Bayar</label>
                    <select name="filterPaymentMethod" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-3 text-stone-700">
                        <option value="">Semua Metode</option>
                        <option value="cash" {{ $filterPaymentMethod === 'cash' ? 'selected' : '' }}>Tunai</option>
                        <option value="qris" {{ $filterPaymentMethod === 'qris' ? 'selected' : '' }}>QRIS</option>
                        <option value="transfer" {{ $filterPaymentMethod === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="ewallet" {{ $filterPaymentMethod === 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                    </select>
                </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-1">Dari Tanggal</label>
                        <input type="date" name="dateFrom" value="{{ $dateFrom }}" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-2 text-stone-700" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-500 mb-1">Sampai</label>
                        <input type="date" name="dateTo" value="{{ $dateTo }}" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-stone-200 bg-stone-50 h-9 px-2 text-stone-700" />
                    </div>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 h-9 px-3 rounded-xl bg-[#0A3D91] text-white text-xs font-semibold hover:bg-[#082f72] transition">
                        Terapkan
                    </button>
                    @if($search || $filterOutlet || $filterStatus || $filterPaymentMethod || $dateFrom || $dateTo)
                        <a href="{{ route($transactionsRoute, ['tab' => $activeTab]) }}" class="h-9 px-3 rounded-xl border border-stone-200 bg-white text-stone-600 hover:bg-stone-50 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- TAB 1: UNIFIED END-TO-END BOOKING TRANSACTIONS --}}
    @if($activeTab === 'bookings')
        <div class="bg-white border border-stone-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-stone-900">Daftar Order &amp; Jejak Layanan End-to-End</h3>
                    <p class="text-[11px] text-stone-500">
                        Menampilkan {{ $bookingTransactions->firstItem() ?? 0 }}–{{ $bookingTransactions->lastItem() ?? 0 }} dari {{ number_format($bookingTransactions->total()) }} order (diurutkan dari terbaru).
                    </p>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-stone-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> WA Terkirim
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> Belum Terkirim (Klik untuk Kirim)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-red-500"></span> Gagal (Klik Kirim Ulang)
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse min-w-[1120px]">
                    <thead>
                        <tr class="bg-stone-50 border-b border-stone-200 text-stone-500 font-semibold text-[11px]">
                            <th class="py-3 px-4">Order &amp; Pelanggan</th>
                            <th class="py-3 px-4">Layanan &amp; Stylist</th>
                            <th class="py-3 px-4">Rekaman Waktu (Awal &rarr; Check-In &rarr; Selesai)</th>
                            <th class="py-3 px-4">Status 3 Chat WhatsApp (Klik Kirim)</th>
                            <th class="py-3 px-4 text-right">Total &amp; Bayar</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 bg-white text-stone-700">
                        @forelse($bookingTransactions as $b)
                            @php
                                $analysis = $bookingAnalytics[$b->id] ?? null;
                                $wa = $analysis['wa'] ?? [];
                                $emailInfo = $analysis['email'] ?? [];
                                $tl = $analysis['timeline'] ?? [];
                                $stBadge = $statusLabels[$b->status] ?? ['label' => ucfirst($b->status), 'class' => 'bg-stone-100 text-stone-700 border-stone-200'];
                                $firstPayment = $b->payments->sortByDesc('id')->first();
                                $payMethod = $firstPayment ? ($paymentLabels[$firstPayment->payment_method] ?? ucfirst($firstPayment->payment_method)) : 'Bayar di Studio';
                                $payPaid = $firstPayment && in_array($firstPayment->status, ['paid', 'completed'], true);
                                $serviceNames = $b->items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan Studio';
                                $hasPhone = !empty($b->customer?->phone);
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition align-top">
                                {{-- 1. Order & Customer --}}
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono font-bold text-stone-900 text-xs">{{ $b->booking_code }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $b->source === 'walk_in' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700' }}">
                                            {{ $b->source === 'walk_in' ? 'Walk-In' : 'Online' }}
                                        </span>
                                    </div>
                                    <div class="font-semibold text-stone-800 mt-1">{{ $b->customer?->name ?? 'Pelanggan' }}</div>
                                    <div class="text-[11px] text-stone-500 font-mono">{{ $b->customer?->phone ?? 'Tanpa No. HP' }}</div>
                                    <div class="text-[10px] text-stone-400 mt-1">
                                        Order: {{ $b->created_at ? $b->created_at->format('d/m/Y H:i') : '-' }} WIB
                                    </div>
                                </td>

                                {{-- 2. Service & Stylist --}}
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-stone-800 leading-snug">{{ $serviceNames }}</div>
                                    <div class="text-[11px] text-stone-500 mt-1 flex items-center gap-1">
                                        <svg class="w-3 h-3 text-stone-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>{{ $b->stylist?->name ?? 'Belum dipilih' }}</span>
                                    </div>
                                    <div class="text-[11px] text-stone-400 mt-0.5">{{ $b->outlet?->name ?? 'MORE Hair Studio' }}</div>
                                </td>

                                {{-- 3. End-to-End Timing (Jadwal, Check-In, Selesai) --}}
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-stone-400">Jadwal:</span>
                                            <span class="font-medium text-stone-700 tabular-nums">
                                                {{ $b->booking_date ? $b->booking_date->format('d M Y') : '-' }}
                                                @if(!empty($tl['slot_start']))
                                                    &bull; {{ $tl['slot_start'] }}{{ !empty($tl['slot_end']) ? '-' . $tl['slot_end'] : '' }}
                                                @endif
                                            </span>
                                        </div>

                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-stone-400">Check-In:</span>
                                            @if(!empty($tl['checked_in_at']))
                                                <span class="font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded tabular-nums">
                                                    {{ $tl['checked_in_at']->format('d/m H:i') }} WIB
                                                </span>
                                            @else
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-stone-400">Belum</span>
                                                    @if(in_array($b->status, ['pending', 'confirmed'], true))
                                                        <form method="POST" action="{{ route($lifecycleRouteName, ['id' => $b->id, 'action' => 'checkin']) }}" class="inline">
                                                            @csrf
                                                            <button type="submit" class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-semibold hover:bg-indigo-700 transition">
                                                                Catat Check-In
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-stone-400">Selesai:</span>
                                            @if(!empty($tl['completed_at']))
                                                <span class="font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded tabular-nums">
                                                    {{ $tl['completed_at']->format('d/m H:i') }} WIB
                                                    @if(!empty($tl['duration_minutes']))
                                                        ({{ $tl['duration_minutes'] }} mnt)
                                                    @endif
                                                </span>
                                            @else
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-stone-400">Belum</span>
                                                    @if(in_array($b->status, ['checked_in', 'pending_completion_approval'], true))
                                                        <form method="POST" action="{{ route($lifecycleRouteName, ['id' => $b->id, 'action' => 'complete']) }}" class="inline">
                                                            @csrf
                                                            <button type="submit" class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-semibold hover:bg-emerald-700 transition">
                                                                Tandai Selesai
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- 4. 3 Mandatory WhatsApp Chat Stages (Clickable!) --}}
                                <td class="py-3.5 px-4">
                                    <div class="space-y-1.5">
                                        @foreach(['ticket' => '1. Chat Tiket', 'confirm' => '2. Chat Konfirmasi', 'thanks' => '3. Chat Terima Kasih'] as $stageKey => $stageTitle)
                                            @php
                                                $st = $wa[$stageKey] ?? ['state' => 'pending', 'sent' => false, 'at_formatted' => null, 'error' => null];
                                                $btnClasses = match($st['state']) {
                                                    'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
                                                    'failed' => 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100',
                                                    default => 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
                                                };
                                            @endphp
                                            <div class="flex items-center justify-between gap-2">
                                                <button type="button"
                                                    onclick="sendWaStage(this, {{ $b->id }}, '{{ $stageKey }}', '{{ route($sendWaRouteName, ['id' => $b->id, 'stage' => $stageKey]) }}', {{ $st['sent'] ? 'true' : 'false' }}, '{{ $stageTitle }}')"
                                                    {{ !$hasPhone ? 'disabled' : '' }}
                                                    title="{{ !$hasPhone ? 'Pelanggan tidak memiliki nomor HP' : ($st['sent'] ? 'Sudah terkirim (' . ($st['at_formatted'] ?? '-') . '). Klik untuk kirim ulang.' : ($st['state'] === 'failed' ? 'Gagal sebelumnya: ' . ($st['error'] ?? 'Error') . '. Klik untuk kirim ulang.' : 'Belum terkirim. Klik untuk kirim sekarang via WhatsApp.')) }}"
                                                    class="w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition disabled:opacity-40 disabled:cursor-not-allowed {{ $btnClasses }}">
                                                    <span class="inline-flex items-center gap-1.5 truncate">
                                                        @if($st['state'] === 'sent')
                                                            <svg class="w-3.5 h-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                        @elseif($st['state'] === 'failed')
                                                            <svg class="w-3.5 h-3.5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                        @else
                                                            <svg class="w-3.5 h-3.5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                                            </svg>
                                                        @endif
                                                        <span>{{ $stageTitle }}</span>
                                                    </span>
                                                    <span class="stage-meta text-[10px] shrink-0 tabular-nums">
                                                        @if($st['state'] === 'sent')
                                                            {{ $st['at_formatted'] ?? 'Terkirim' }}
                                                        @elseif($st['state'] === 'failed')
                                                            Gagal &bull; Kirim Ulang
                                                        @else
                                                            Belum &bull; Kirim
                                                        @endif
                                                    </span>
                                                </button>
                                            </div>
                                        @endforeach

                                        {{-- Small email indicator --}}
                                        <div class="pt-0.5 flex items-center justify-between text-[10px] text-stone-400">
                                            <span>Email Tiket:</span>
                                            @if($emailInfo['sent'] ?? false)
                                                <span class="text-emerald-600 font-semibold">Terkirim</span>
                                            @elseif(!empty($b->customer?->email))
                                                <span class="text-stone-500">Belum tercatat</span>
                                            @else
                                                <span>Tidak ada email</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- 5. Total & Payment --}}
                                <td class="py-3.5 px-4 text-right">
                                    <div class="font-bold text-stone-900 tabular-nums">Rp {{ number_format((float) $b->net_amount, 0, ',', '.') }}</div>
                                    @if((float) $b->discount_amount > 0)
                                        <div class="text-[10px] text-emerald-600">Diskon Rp {{ number_format((float) $b->discount_amount, 0, ',', '.') }}</div>
                                    @endif
                                    <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold {{ $payPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">
                                        <span>{{ $payMethod }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $payPaid ? 'Lunas' : 'Pending' }}</span>
                                    </div>
                                </td>

                                {{-- 6. Order Status --}}
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $stBadge['class'] }}">
                                        {{ $stBadge['label'] }}
                                    </span>
                                </td>

                                {{-- 7. Actions --}}
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route($transactionsRoute, array_merge(request()->query(), ['view_booking' => $b->id])) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 text-[11px] font-semibold transition">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Detail
                                        </a>

                                        @if(auth()->user()->role === 'super_admin')
                                            <form method="POST" action="{{ route('admin.bookings.destroy', $b->id) }}"
                                                  onsubmit="return confirm('Hapus permanen order {{ $b->booking_code }} beserta tiket, log WA, dan pembayarannya? Tindakan ini tidak dapat dibatalkan.');"
                                                  class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Order Permanen"
                                                        class="inline-flex items-center p-1.5 rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-stone-400 text-xs">
                                    Tidak ada riwayat order yang cocok dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($bookingTransactions->hasPages())
                <div class="px-5 py-4 border-t border-stone-100">
                    {{ $bookingTransactions->links() }}
                </div>
            @endif
        </div>
    @else
        {{-- TAB 2: STANDALONE POS CASHIER TRANSACTIONS --}}
        <div class="bg-white border border-stone-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100">
                <h3 class="text-sm font-bold text-stone-900">Riwayat Struk Kasir POS</h3>
                <p class="text-[11px] text-stone-500">Daftar transaksi langsung melalui modul POS Kasir beserta cetak ulang struk &amp; otorisasi refund.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-stone-50 border-b border-stone-200 text-stone-500 font-semibold text-[11px]">
                            <th class="py-3 px-4 w-36">Waktu</th>
                            <th class="py-3 px-4">No. Transaksi</th>
                            <th class="py-3 px-4">Outlet</th>
                            <th class="py-3 px-4">Pelanggan</th>
                            <th class="py-3 px-4">Total Bayar</th>
                            <th class="py-3 px-4 text-center">Metode</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 bg-white text-stone-700">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-stone-50/70 transition">
                                <td class="py-3 px-4 font-mono text-[11px] text-stone-500">{{ $tx->completed_at ? $tx->completed_at->format('d/m/Y H:i') : $tx->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-stone-900">{{ $tx->transaction_number }}</td>
                                <td class="py-3 px-4 text-stone-600">{{ $tx->outlet?->name ?? '-' }}</td>
                                <td class="py-3 px-4 font-semibold text-stone-800">{{ $tx->customer ? $tx->customer->name : 'Tamu (Walk-In)' }}</td>
                                <td class="py-3 px-4 font-bold text-stone-900 tabular-nums">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-blue-50 text-blue-700">
                                        {{ $tx->payment_method ?: 'Cash' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($tx->status === 'completed')
                                        <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded text-[10px] font-semibold">Selesai</span>
                                    @elseif($tx->status === 'refunded')
                                        <span class="px-2 py-0.5 bg-red-50 text-red-700 rounded text-[10px] font-semibold">Refund</span>
                                    @else
                                        <span class="px-2 py-0.5 bg-stone-100 text-stone-600 rounded text-[10px] font-semibold">{{ $tx->status }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5">
                                    <a href="{{ route($transactionsRoute, array_merge(request()->query(), ['tab' => 'pos', 'view_tx' => $tx->id])) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 rounded-lg text-[11px] font-semibold transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Struk
                                    </a>
                                    @if($tx->status === 'completed' && auth()->user()->role === 'super_admin')
                                        <form method="POST" action="{{ route('admin.transactions.refund', $tx->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan & me-refund transaksi POS ini?')" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-red-50 text-red-700 hover:bg-red-100 transition rounded-lg">
                                                Refund
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-stone-400 text-xs">
                                    Belum ada transaksi checkout langsung di POS Kasir. Seluruh riwayat order pelanggan dapat dilihat pada tab <strong>Order &amp; Booking</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="px-5 py-4 border-t border-stone-100">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- END-TO-END BOOKING DETAIL MODAL --}}
    @if($selectedBooking && $selectedBookingAnalysis)
        @php
            $sbTl = $selectedBookingAnalysis['timeline'];
            $sbWa = $selectedBookingAnalysis['wa'];
            $sbEmail = $selectedBookingAnalysis['email'];
            $sbSt = $statusLabels[$selectedBooking->status] ?? ['label' => ucfirst($selectedBooking->status), 'class' => 'bg-stone-100 text-stone-700 border-stone-200'];
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-stone-950/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-stone-200 rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden my-8">
                {{-- Modal Header --}}
                <div class="px-6 py-4 bg-stone-50 border-b border-stone-200 flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-stone-900">Jejak Transaksi End-to-End</h3>
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-stone-200/80 text-stone-800">{{ $selectedBooking->booking_code }}</span>
                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $sbSt['class'] }}">{{ $sbSt['label'] }}</span>
                        </div>
                        <p class="text-xs text-stone-500 mt-0.5">
                            {{ $selectedBooking->customer?->name ?? 'Pelanggan' }} &bull; {{ $selectedBooking->customer?->phone ?? '-' }} &bull; {{ $selectedBooking->outlet?->name ?? '-' }}
                        </p>
                    </div>
                    <a href="{{ route($transactionsRoute, request()->except('view_booking')) }}" class="p-2 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-200/60 transition" aria-label="Tutup">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                </div>

                <div class="p-6 space-y-6 max-h-[78vh] overflow-y-auto">
                    {{-- 1. End-to-End Timing Milestones --}}
                    <div>
                        <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-3">Rekaman Waktu Layanan (Awal hingga Akhir)</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-xl border border-stone-200 p-3 bg-stone-50/70">
                                <p class="text-[10px] font-semibold text-stone-500">1. Order Dibuat</p>
                                <p class="text-xs font-bold text-stone-900 mt-1 tabular-nums">{{ $sbTl['ordered_at'] ? $sbTl['ordered_at']->format('d M Y H:i') : '-' }}</p>
                            </div>
                            <div class="rounded-xl border border-stone-200 p-3 bg-stone-50/70">
                                <p class="text-[10px] font-semibold text-stone-500">2. Jadwal Sesi</p>
                                <p class="text-xs font-bold text-stone-900 mt-1 tabular-nums">
                                    {{ $sbTl['slot_date'] ? $sbTl['slot_date']->format('d M Y') : '-' }}
                                    {{ $sbTl['slot_start'] ? '• ' . $sbTl['slot_start'] : '' }}
                                </p>
                            </div>
                            <div class="rounded-xl border {{ $sbTl['checked_in_at'] ? 'border-indigo-200 bg-indigo-50/50' : 'border-stone-200 bg-stone-50/50' }} p-3">
                                <p class="text-[10px] font-semibold {{ $sbTl['checked_in_at'] ? 'text-indigo-700' : 'text-stone-500' }}">3. Jam Check-In</p>
                                <p class="text-xs font-bold {{ $sbTl['checked_in_at'] ? 'text-indigo-900' : 'text-stone-400' }} mt-1 tabular-nums">
                                    {{ $sbTl['checked_in_at'] ? $sbTl['checked_in_at']->format('d M Y H:i') . ' WIB' : 'Belum check-in' }}
                                </p>
                            </div>
                            <div class="rounded-xl border {{ $sbTl['completed_at'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-stone-200 bg-stone-50/50' }} p-3">
                                <p class="text-[10px] font-semibold {{ $sbTl['completed_at'] ? 'text-emerald-700' : 'text-stone-500' }}">4. Jam Selesai</p>
                                <p class="text-xs font-bold {{ $sbTl['completed_at'] ? 'text-emerald-900' : 'text-stone-400' }} mt-1 tabular-nums">
                                    {{ $sbTl['completed_at'] ? $sbTl['completed_at']->format('d M Y H:i') . ' WIB' : 'Belum selesai' }}
                                </p>
                                @if(!empty($sbTl['duration_minutes']))
                                    <p class="text-[10px] text-emerald-700 mt-0.5">Durasi: {{ $sbTl['duration_minutes'] }} menit</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 2. 3 Mandatory WhatsApp Stages Control --}}
                    <div>
                        <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-3">Status &amp; Pengiriman 3 Chat WhatsApp Pelanggan</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach(['ticket' => '1. Chat Tiket (E-Ticket QR)', 'confirm' => '2. Chat Konfirmasi Jadwal', 'thanks' => '3. Chat Terima Kasih'] as $stageKey => $stageTitle)
                                @php $st = $sbWa[$stageKey]; @endphp
                                <div class="rounded-xl border p-3.5 {{ $st['sent'] ? 'border-emerald-200 bg-emerald-50/40' : ($st['state'] === 'failed' ? 'border-red-200 bg-red-50/40' : 'border-amber-200 bg-amber-50/40') }}">
                                    <p class="text-xs font-bold text-stone-900">{{ $stageTitle }}</p>
                                    <p class="text-[11px] mt-1 {{ $st['sent'] ? 'text-emerald-700' : ($st['state'] === 'failed' ? 'text-red-700' : 'text-amber-700') }}">
                                        @if($st['sent'])
                                            Terkirim {{ $st['at'] ? $st['at']->format('d/m/Y H:i') . ' WIB' : '' }}
                                        @elseif($st['state'] === 'failed')
                                            Gagal: {{ $st['error'] ?: 'Gateway error' }}
                                        @else
                                            Belum pernah terkirim
                                        @endif
                                    </p>
                                    <button type="button"
                                        onclick="sendWaStage(this, {{ $selectedBooking->id }}, '{{ $stageKey }}', '{{ route($sendWaRouteName, ['id' => $selectedBooking->id, 'stage' => $stageKey]) }}', {{ $st['sent'] ? 'true' : 'false' }}, '{{ $stageTitle }}')"
                                        class="mt-3 w-full py-1.5 px-3 rounded-lg text-[11px] font-semibold transition {{ $st['sent'] ? 'bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50' : 'bg-[#0A3D91] text-white hover:bg-[#082f72]' }}">
                                        <span class="stage-meta">{{ $st['sent'] ? 'Kirim Ulang WA' : 'Kirim WA Sekarang' }}</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 3. Timeline Log of Status Changes --}}
                    <div>
                        <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-3">Kronologi Perubahan Status</h4>
                        <div class="border border-stone-200 rounded-xl divide-y divide-stone-100">
                            @forelse($selectedBooking->statusHistories->sortBy('created_at') as $h)
                                <div class="px-4 py-2.5 flex items-start justify-between gap-3 text-xs">
                                    <div>
                                        <span class="font-semibold text-stone-800 uppercase text-[11px]">{{ $h->status }}</span>
                                        <p class="text-stone-500 text-[11px] mt-0.5">{{ $h->reason ?: 'Status diperbarui' }}</p>
                                    </div>
                                    <span class="font-mono text-[11px] text-stone-400 shrink-0">{{ $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '-' }}</span>
                                </div>
                            @empty
                                <div class="px-4 py-4 text-xs text-stone-400 text-center">Belum ada riwayat status tambahan.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- 4. Complete WA & Email Delivery Logs for this Booking --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Log Pengiriman WhatsApp ({{ $selectedBooking->whatsappMessages->count() }})</h4>
                            <div class="border border-stone-200 rounded-xl divide-y divide-stone-100 max-h-52 overflow-y-auto">
                                @forelse($selectedBooking->whatsappMessages->sortByDesc('id') as $wm)
                                    <div class="p-3 text-[11px] space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-semibold text-stone-700">{{ $wm->recipient }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ in_array(strtoupper($wm->status), ['SENT','DELIVERED','READ']) ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                {{ $wm->status }} ({{ $wm->provider }})
                                            </span>
                                        </div>
                                        @if($wm->template_name)
                                            <div class="text-[10px] text-blue-700 font-mono">Tag: {{ $wm->template_name }}</div>
                                        @endif
                                        <p class="text-stone-500 line-clamp-2">{{ $wm->body }}</p>
                                        <div class="text-[10px] text-stone-400">{{ ($wm->sent_at ?? $wm->created_at)?->format('d/m/Y H:i:s') }}</div>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-stone-400 text-[11px]">Belum ada log WhatsApp tercatat.</div>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Log Pengiriman Email ({{ $selectedBooking->emailLogs->count() }})</h4>
                            <div class="border border-stone-200 rounded-xl divide-y divide-stone-100 max-h-52 overflow-y-auto">
                                @forelse($selectedBooking->emailLogs->sortByDesc('id') as $el)
                                    <div class="p-3 text-[11px] space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-semibold text-stone-700 truncate">{{ $el->recipient }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ strtoupper($el->status) === 'SENT' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                {{ $el->status }}
                                            </span>
                                        </div>
                                        <p class="text-stone-600 font-medium">{{ $el->subject }}</p>
                                        @if($el->error_message)
                                            <p class="text-red-600 text-[10px]">{{ $el->error_message }}</p>
                                        @endif
                                        <div class="text-[10px] text-stone-400">{{ $el->created_at?->format('d/m/Y H:i:s') }}</div>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-stone-400 text-[11px]">Belum ada log Email tercatat.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-stone-50 border-t border-stone-200 flex items-center justify-between">
                    <div class="text-xs text-stone-600">
                        Total Bayar: <strong class="text-stone-900">Rp {{ number_format((float) $selectedBooking->net_amount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($selectedBooking->ticket)
                            <a href="{{ url('/booking/ticket/' . $selectedBooking->booking_code) }}" target="_blank"
                               class="px-3.5 py-2 rounded-xl border border-stone-200 bg-white text-stone-700 hover:bg-stone-100 text-xs font-semibold transition">
                                Buka E-Ticket
                            </a>
                        @endif
                        <a href="{{ route($transactionsRoute, request()->except('view_booking')) }}"
                           class="px-4 py-2 rounded-xl bg-stone-900 text-white hover:bg-stone-800 text-xs font-semibold transition">
                            Tutup
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Printable Thermal Receipt Modal (POS Tab) --}}
    @if($selectedTransaction)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-stone-950/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border rounded-2xl p-6 max-w-sm w-full shadow-2xl space-y-6">
                <div id="receipt-reprint" class="receipt-thermal p-4 border-dashed border-2 border-stone-300 font-mono text-xxs text-stone-800 space-y-4">
                    <div class="text-center space-y-1">
                        <h2 class="text-base font-bold uppercase text-stone-900">MORE HAIR STUDIO</h2>
                        <p class="text-[10px]">{{ $selectedTransaction->outlet?->name }}</p>
                        <p class="text-[9px] text-stone-500">Invoice: {{ $selectedTransaction->transaction_number }}</p>
                    </div>
                    <div class="border-b border-dashed pb-2 space-y-1">
                        <div class="flex justify-between">
                            <span>Waktu:</span>
                            <span>{{ $selectedTransaction->completed_at ? $selectedTransaction->completed_at->format('d/m/Y H:i') : $selectedTransaction->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Status:</span>
                            <span class="font-bold uppercase text-stone-900">{{ $selectedTransaction->status }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Pelanggan:</span>
                            <span>{{ $selectedTransaction->customer ? $selectedTransaction->customer->name : 'Tamu' }}</span>
                        </div>
                        @if($selectedTransaction->stylist)
                            <div class="flex justify-between">
                                <span>Stylist:</span>
                                <span>{{ $selectedTransaction->stylist->name }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="border-b border-dashed pb-2 space-y-2">
                        @foreach($selectedTransaction->items as $tItem)
                            <div class="space-y-1">
                                <div class="flex justify-between font-bold">
                                    <span>[{{ strtoupper($tItem->item_type) }}] {{ $tItem->item_type === 'service' ? $tItem->service?->name : $tItem->product?->name }}</span>
                                    <span>x{{ $tItem->quantity }}</span>
                                </div>
                                <div class="flex justify-between text-stone-500">
                                    <span>@ Rp {{ number_format($tItem->unit_price, 0, ',', '.') }}</span>
                                    <span>Rp {{ number_format($tItem->subtotal, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="space-y-1 pt-1 text-right">
                        <div class="flex justify-between">
                            <span>Subtotal:</span>
                            <span>Rp {{ number_format($selectedTransaction->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($selectedTransaction->discount > 0)
                            <div class="flex justify-between text-red-600">
                                <span>Diskon:</span>
                                <span>-Rp {{ number_format($selectedTransaction->discount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span>PPN (10%):</span>
                            <span>Rp {{ number_format($selectedTransaction->tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-stone-900 border-t border-dashed pt-2">
                            <span>GRAND TOTAL:</span>
                            <span>Rp {{ number_format($selectedTransaction->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="text-center pt-4 border-t border-dashed space-y-1 text-stone-500">
                        <p class="font-bold text-stone-800">TERIMA KASIH</p>
                        <p>Salinan Struk Transaksi Resmi</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route($transactionsRoute, request()->except('view_tx')) }}" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-semibold rounded-xl transition border border-stone-200">Tutup</a>
                    <button onclick="window.print()" class="px-4 py-2 text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition rounded-xl flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Cetak Struk
                    </button>
                </div>
            </div>
        </div>

        <style>
            @media print {
                body * { visibility: hidden; }
                #receipt-reprint, #receipt-reprint * { visibility: visible; }
                #receipt-reprint {
                    position: absolute; left: 0; top: 0; width: 80mm; margin: 0; padding: 10px; border: none;
                }
            }
        </style>
    @endif
</div>

<script>
    function showWaToast(message, isSuccess) {
        const toast = document.getElementById('wa-toast');
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'fixed bottom-5 right-5 z-50 max-w-sm rounded-xl border px-4 py-3 text-xs font-semibold shadow-lg transition-all ' +
            (isSuccess
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-red-50 border-red-200 text-red-800');
        clearTimeout(window.__waToastTimer);
        window.__waToastTimer = setTimeout(() => toast.classList.add('hidden'), 4500);
    }

    async function sendWaStage(btn, bookingId, stage, url, alreadySent, stageLabel) {
        if (alreadySent) {
            if (!confirm(stageLabel + ' sudah pernah terkirim untuk order ini. Kirim ulang via WhatsApp sekarang?')) {
                return;
            }
        }

        const metaEl = btn.querySelector('.stage-meta');
        const originalText = metaEl ? metaEl.textContent : '';
        btn.disabled = true;
        if (metaEl) metaEl.textContent = 'Mengirim...';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            });

            const data = await res.json();
            if (res.ok && data.success) {
                btn.classList.remove('bg-amber-50', 'text-amber-800', 'border-amber-200', 'hover:bg-amber-100', 'bg-red-50', 'text-red-700', 'border-red-200', 'hover:bg-red-100', 'bg-[#0A3D91]', 'text-white');
                btn.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200', 'hover:bg-emerald-100');
                if (metaEl) metaEl.textContent = data.sent_at || 'Terkirim';
                btn.setAttribute('onclick', `sendWaStage(this, ${bookingId}, '${stage}', '${url}', true, '${stageLabel}')`);
                showWaToast(data.message || (stageLabel + ' berhasil dikirim via WhatsApp.'), true);
            } else {
                btn.classList.remove('bg-amber-50', 'text-amber-800', 'border-amber-200');
                btn.classList.add('bg-red-50', 'text-red-700', 'border-red-200');
                if (metaEl) metaEl.textContent = 'Gagal • Kirim Ulang';
                showWaToast(data.message || ('Gagal mengirim ' + stageLabel), false);
            }
        } catch (err) {
            if (metaEl) metaEl.textContent = originalText || 'Gagal';
            showWaToast('Koneksi terputus saat mengirim WhatsApp.', false);
        } finally {
            btn.disabled = false;
        }
    }
</script>
@endsection
