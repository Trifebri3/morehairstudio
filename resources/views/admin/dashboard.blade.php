@extends('layouts.admin')

@section('page_title', 'Dashboard Super Admin')

@section('content')
@php
    $statusLabels = [
        'completed'  => 'Selesai',
        'confirmed'  => 'Terkonfirmasi',
        'pending'    => 'Menunggu',
        'checked_in' => 'Sudah Hadir',
        'cancelled'  => 'Dibatalkan',
        'expired'    => 'Kedaluwarsa',
        'no_show'    => 'Tidak Hadir',
    ];
    $roleLabels = [
        'super_admin'  => 'Super Admin',
        'outlet_admin' => 'Admin Cabang',
        'stylist'      => 'Stylist',
    ];
@endphp

<div class="space-y-6 pb-8">

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Welcome & Quick Actions Header -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
                    Selamat Datang, {{ auth()->user()->name }}
                </h2>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Sistem Aktif
                </span>
            </div>
            <p class="text-sm text-slate-500 max-w-2xl leading-relaxed">
                Ringkasan performa studio, pendapatan, reservasi terbaru, dan pengelolaan cabang dalam satu tampilan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.pos') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-[#0A3D91] hover:bg-[#082f70] text-white transition shadow-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Buka Kasir (POS)</span>
            </a>
            <a href="{{ route('admin.analytics') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 transition">
                <svg class="w-4 h-4 text-[#0A3D91]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Laporan &amp; Analitik</span>
            </a>
        </div>
    </div>

    <!-- KPI Summary Grid (Balanced 4-Column Responsive) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <!-- Total Pendapatan -->
        <div class="w-full bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-slate-300 transition flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Total Pendapatan</p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums mt-1.5 truncate" title="Rp {{ number_format($totalRevenue, 0, ',', '.') }}">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-emerald-700 font-medium">
                Akumulasi pembayaran bersih yang selesai
            </div>
        </div>

        <!-- Total Reservasi -->
        <div class="w-full bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-slate-300 transition flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Total Reservasi</p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums mt-1.5">
                        {{ number_format($totalBookings, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A3D91] border border-blue-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 font-medium">
                Pesanan online dan datang langsung (walk-in)
            </div>
        </div>

        <!-- Total Pelanggan -->
        <div class="w-full bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-slate-300 transition flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Total Pelanggan</p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums mt-1.5">
                        {{ number_format($totalCustomers, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 font-medium">
                Jumlah pelanggan yang terdaftar di sistem
            </div>
        </div>

        <!-- Cabang Aktif -->
        <div class="w-full bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-slate-300 transition flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Cabang Aktif</p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums mt-1.5">
                        {{ $totalOutlets }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 font-medium">
                Studio yang sedang beroperasi
            </div>
        </div>
    </div>

    <!-- Peringkat Sumber Informasi (Dari Mana Pelanggan Tahu MORE) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 mb-5 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-[#c9512d] border border-orange-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-semibold text-slate-900">Asal Informasi Pelanggan</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        Saluran promosi yang paling banyak mendatangkan reservasi dan pelanggan baru.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if(isset($referralStats['top_source']) && $referralStats['top_source'] && $referralStats['total'] > 0)
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                        <span>Terbanyak:</span>
                        <span class="font-bold text-slate-900">{{ $referralStats['top_source']['channel'] }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-950 text-[11px] font-semibold tabular-nums">
                            {{ $referralStats['top_source']['count'] }} ({{ $referralStats['top_source']['percentage'] }}%)
                        </span>
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs font-medium">
                        <span class="w-2 h-2 rounded-full bg-[#c9512d]"></span>
                        <span>Menunggu data survei dari reservasi baru</span>
                    </div>
                @endif

                <a href="{{ route('admin.crm') }}" class="text-xs sm:text-sm font-semibold text-[#0A3D91] hover:underline whitespace-nowrap">
                    Lihat Detail Analisis &rarr;
                </a>
            </div>
        </div>

        @if($referralStats['total'] > 0)
            <!-- Visual Segmented Proportion Bar -->
            <div class="mb-5 space-y-2">
                <div class="flex justify-between items-center text-xs text-slate-500 font-medium">
                    <span>Perbandingan Sumber Promosi (Total: <strong class="text-slate-700 tabular-nums">{{ $referralStats['total'] }}</strong> Respon)</span>
                    <span class="tabular-nums text-slate-700 font-semibold">100%</span>
                </div>
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex">
                    @foreach($referralStats['rankings'] as $ref)
                        @if($ref['count'] > 0)
                            <div class="{{ $ref['styling']['bar'] ?? 'bg-slate-500' }} h-full transition-all duration-500"
                                 style="width: {{ $ref['percentage'] }}%"
                                 title="{{ $ref['channel'] }}: {{ $ref['count'] }} ({{ $ref['percentage'] }}%)">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Channels Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-3">
            @foreach($referralStats['rankings'] as $ref)
                <div class="p-4 rounded-xl border transition-all duration-150 flex flex-col justify-between {{ $ref['is_top'] ? 'border-amber-300 bg-amber-50/40 ring-1 ring-amber-200' : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300' }}">
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold tabular-nums {{ $ref['is_top'] ? 'bg-amber-400 text-slate-900' : ($ref['rank'] === 2 ? 'bg-slate-200 text-slate-700' : 'bg-slate-200/70 text-slate-600') }}">
                                #{{ $ref['rank'] }}
                            </span>
                            <span class="w-7 h-7 rounded-lg border flex items-center justify-center {{ $ref['styling']['icon_color'] ?? 'text-slate-600 bg-white border-slate-200' }}">
                                <x-ui.channel-icon :name="$ref['styling']['icon'] ?? 'tag'" class="w-3.5 h-3.5" />
                            </span>
                        </div>

                        <p class="font-semibold text-xs sm:text-sm text-slate-900 truncate" title="{{ $ref['channel'] }}">
                            {{ $ref['channel'] }}
                        </p>

                        @if($ref['is_top'])
                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-200/80 text-amber-900">
                                Paling Banyak
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 pt-2.5 border-t border-slate-200/70">
                        <div class="flex items-baseline justify-between mb-1.5">
                            <div class="flex items-baseline gap-1">
                                <span class="font-bold text-lg text-slate-900 tabular-nums">{{ $ref['count'] }}</span>
                                <span class="text-[11px] text-slate-500">pesanan</span>
                            </div>
                            <span class="text-xs font-semibold tabular-nums {{ $ref['is_top'] ? 'text-amber-800' : 'text-slate-600' }}">
                                {{ $ref['percentage'] }}%
                            </span>
                        </div>

                        <div class="w-full bg-slate-200/80 h-1.5 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $ref['styling']['bar'] ?? 'bg-slate-500' }}" style="width: {{ max(3, $ref['percentage']) }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if(!empty($referralStats['custom_details']))
            <div class="mt-5 pt-4 border-t border-slate-100">
                <p class="text-xs font-semibold text-slate-600 mb-2.5">
                    Rincian Jawaban Pelanggan (Pilihan Lainnya)
                </p>
                <div class="flex flex-wrap gap-2">
                    @foreach($referralStats['custom_details'] as $text => $cnt)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200 text-xs text-slate-700">
                            <span class="font-medium">"{{ $text }}"</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-slate-200/80 text-slate-900 text-[11px] font-semibold tabular-nums">{{ $cnt }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Reservasi Terbaru -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
            <div>
                <h3 class="text-base sm:text-lg font-semibold text-slate-900">Reservasi Terbaru</h3>
                <p class="text-xs sm:text-sm text-slate-500">Daftar pesanan terbaru dari seluruh cabang studio.</p>
            </div>
            <a href="{{ route('admin.transactions') }}" class="text-xs sm:text-sm font-semibold text-[#0A3D91] hover:underline self-start sm:self-auto">
                Lihat Semua Transaksi &rarr;
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-semibold">
                        <th class="py-3.5 px-4 whitespace-nowrap">Kode Reservasi</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Nama Pelanggan</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Cabang Studio</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Stylist</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Tanggal</th>
                        <th class="py-3.5 px-4 whitespace-nowrap text-right">Total Biaya</th>
                        <th class="py-3.5 px-4 whitespace-nowrap text-center">Status</th>
                        <th class="py-3.5 px-4 whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($recentBookings as $booking)
                        <tr class="hover:bg-slate-50/80 transition duration-150">
                            <td class="py-3.5 px-4 font-semibold text-[#0A3D91] tabular-nums whitespace-nowrap">{{ $booking->booking_code }}</td>
                            <td class="py-3.5 px-4 font-medium text-slate-900 whitespace-nowrap">{{ $booking->customer?->name ?? 'Tamu' }}</td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $booking->outlet?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $booking->stylist?->name ?? 'Stylist Tersedia' }}</td>
                            <td class="py-3.5 px-4 text-slate-500 tabular-nums whitespace-nowrap">{{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') : '-' }}</td>
                            <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">Rp {{ number_format($booking->net_amount ?? 0, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <x-ui.badge variant="{{ $booking->status === 'completed' ? 'success' : ($booking->status === 'cancelled' ? 'danger' : 'primary') }}">
                                    {{ $statusLabels[$booking->status] ?? ucfirst($booking->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <form method="POST"
                                      action="{{ route('admin.bookings.destroy', $booking->id) }}"
                                      class="inline-block"
                                      onsubmit="return confirm('Hapus permanen reservasi {{ $booking->booking_code }} beserta tiket, pembayaran, dan log WA/Email terkait?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data reservasi terbaru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($recentBookings, 'hasPages') && $recentBookings->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $recentBookings->links() }}
            </div>
        @endif
    </div>

    <!-- Daftar Akun & Uji Akses -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
            <div>
                <h3 class="text-base sm:text-lg font-semibold text-slate-900">Daftar Akun &amp; Uji Akses</h3>
                <p class="text-xs sm:text-sm text-slate-500">Masuk sementara sebagai akun admin cabang atau stylist untuk mengecek tampilan dan hak akses mereka.</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="text-xs sm:text-sm font-semibold text-[#0A3D91] hover:underline self-start sm:self-auto">
                Kelola Semua Akun &rarr;
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-semibold">
                        <th class="py-3.5 px-4 whitespace-nowrap">Nama Pengguna</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Email</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Peran</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Cabang Studio</th>
                        <th class="py-3.5 px-4 whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach($users as $usr)
                        <tr class="hover:bg-slate-50/80 transition duration-150">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    @if($usr->isStylist() && $usr->stylist)
                                        <img src="{{ $usr->stylist->display_photo }}" alt="{{ $usr->name }}" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center font-semibold text-slate-700 text-xs uppercase shrink-0">
                                            {{ substr($usr->name, 0, 1) }}
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-semibold text-slate-900 block leading-tight">{{ $usr->name }}</span>
                                        @if($usr->isStylist() && $usr->stylist)
                                            <a href="{{ route('admin.stylists', ['edit' => $usr->stylist->id]) }}" class="text-xs text-[#0A3D91] hover:underline">
                                                {{ $usr->stylist->specialization ?? 'Stylist' }} &rarr;
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $usr->email }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <x-ui.badge variant="{{ $usr->role === 'super_admin' ? 'success' : ($usr->role === 'stylist' ? 'info' : 'neutral') }}">
                                    {{ $roleLabels[$usr->role] ?? str_replace('_', ' ', $usr->role) }}
                                </x-ui.badge>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ $usr->outlet ? $usr->outlet->name : '-' }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($usr->id !== auth()->id())
                                    <a href="{{ route('impersonate.start', ['id' => $usr->id]) }}"
                                       class="inline-flex items-center justify-center px-3.5 py-1.5 bg-[#0A3D91] hover:bg-[#082f70] text-white font-semibold rounded-lg text-xs transition shadow-xs">
                                        Masuk Sebagai Akun Ini
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400 font-medium">Akun Sedang Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($users, 'hasPages') && $users->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
