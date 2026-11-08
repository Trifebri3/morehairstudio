@extends('layouts.public')

@section('title', $outlet->name . ' • Studio Lounge Profile | MORE Hair Studio')
@section('meta_description', 'Profil lengkap studio lounge ' . $outlet->name . ' di Bandung. Alamat, fasilitas, master hair artist yang bertugas, dan daftar layanan reservasi.')
@section('og_image', !empty($outlet->photo_url) ? url($outlet->photo_url) : asset('images/more_studio_interior.jpg'))

@section('content')
<style>
/* ── OUTLET SHOW FONTS ── */
.os-badge   { font-family: 'SuisseIntlMono', monospace !important; font-size: 0.62rem; letter-spacing: 0.18em; text-transform: uppercase; font-weight: 400; }
.os-h1      { font-family: 'Stack Sans Notch', sans-serif !important; font-weight: 800; line-height: 1.05; letter-spacing: -0.03em; }
.os-h2      { font-family: 'Stack Sans Notch', sans-serif !important; font-weight: 800; letter-spacing: -0.01em; }
.os-sub     { font-family: 'Suisse Intl', sans-serif !important; font-weight: 300; line-height: 1.6; }
.os-desc    { font-family: 'Suisse Intl', sans-serif !important; font-weight: 400; line-height: 1.6; }
.os-label   { font-family: 'SuisseIntlMono', monospace !important; font-size: 0.65rem; letter-spacing: 0.12em; text-transform: uppercase; font-weight: 400; }
.os-val     { font-family: 'Suisse Intl', sans-serif !important; font-weight: 400; }
.os-btn     { font-family: 'Stack Sans Notch', sans-serif !important; font-weight: 700; letter-spacing: 0.05em; }
</style>

<div class="bg-white min-h-screen font-sans">
    <!-- Hero Header with Image Overlay -->
    <div class="relative py-20 sm:py-32 px-4 sm:px-6 md:px-12 border-b border-stone-200 overflow-hidden">
        <!-- Background Image -->
        <div class="absolute inset-0 z-0">
            <img src="/images/gallery-13.jpg" alt="{{ $outlet->name }}" class="w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-stone-900/80 backdrop-blur-sm"></div>
        </div>

        <div class="relative z-10 max-w-6xl mx-auto space-y-6">
            <div class="os-badge inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-[#faede7] bg-[#c9512d]/80 backdrop-blur-md px-3 py-1 rounded-full shadow-sm border border-[#c9512d]/50">
                <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                <span>Studio Resmi MORE</span>
            </div>

            <h1 class="os-h1 text-4xl font-display sm:text-5xl md:text-6xl font-black uppercase tracking-tight text-white leading-none drop-shadow-md">
                {{ $outlet->name }}
            </h1>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6 border-t border-white/20 text-xs sm:text-sm text-stone-300 font-sans">
                <div class="space-y-1">
                    <span class="os-label font-bold uppercase text-[10px] tracking-wider text-[#c9512d] block font-mono">Alamat Studio</span>
                    <span class="os-val text-white">{{ $outlet->address }}</span>
                </div>
                <div class="space-y-1">
                    <span class="os-label font-bold uppercase text-[10px] tracking-wider text-[#c9512d] block font-mono">Kontak Reservasi</span>
                    <span class="os-val text-white font-mono">{{ $outlet->phone }} / +{{ $outlet->whatsapp }}</span>
                </div>
                <div class="space-y-1">
                    <span class="os-label font-bold uppercase text-[10px] tracking-wider text-[#c9512d] block font-mono">Jam Operasional</span>
                    <span class="os-val text-white font-mono">
                        @if(is_array($outlet->opening_hours))
                            @foreach($outlet->opening_hours as $day => $hours)
                                <span class="block text-xxs capitalize">
                                    {{ $day }}: 
                                    @if(is_array($hours))
                                        {{ $hours['open'] ?? '' }} - {{ $hours['close'] ?? '' }}
                                    @else
                                        {{ $hours }}
                                    @endif
                                </span>
                            @endforeach
                        @else
                            Setiap Hari: 09:00 - 21:00 WIB
                        @endif
                    </span>
                </div>
            </div>

            <div class="pt-8">
                <a href="{{ route('booking.index', ['outlet_id' => $outlet->id]) }}" class="os-btn inline-flex items-center justify-center px-8 py-4 bg-[#c9512d] hover:bg-[#b74423] text-white font-mono font-bold uppercase tracking-wider rounded-xl transition duration-200 shadow-md text-xs">
                    Booking Di Studio Ini &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 grid grid-cols-1 lg:grid-cols-3 gap-12">
        <!-- Left Side: Profile, Gallery, Stylists -->
        <div class="lg:col-span-2 space-y-12">
            <!-- About Us -->
            <div class="p-8 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-4">
                <span class="os-badge text-xs font-mono font-bold uppercase tracking-wider text-[#c9512d] block">(01) Filosofi Studio</span>
                <h2 class="os-h2 text-xl font-bold uppercase tracking-tight font-display text-stone-900 border-b border-stone-100 pb-3">Tentang Studio Ini</h2>
                <p class="os-desc text-stone-600 text-xs sm:text-sm leading-relaxed font-light font-sans">
                    {{ $outlet->description ?: 'MORE Hair Studio berkomitmen untuk menyajikan pengalaman perawatan rambut premium yang dirancang secara khusus untuk kenyamanan dan keotentikan gaya personal Anda.' }}
                </p>
            </div>

            <!-- Gallery -->
            <div class="p-8 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-6">
                <span class="os-badge text-xs font-mono font-bold uppercase tracking-wider text-[#c9512d] block">(02) Tata Ruang &amp; Atmosfer</span>
                <h2 class="os-h2 text-xl font-bold uppercase tracking-tight font-display text-stone-900 border-b border-stone-100 pb-3">Galeri Studio</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl overflow-hidden h-48 border border-stone-200 group">
                        <img src="/images/gallery-11.jpg" alt="Gallery Image" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </div>
                    <div class="rounded-2xl overflow-hidden h-48 border border-stone-200 group">
                        <img src="/images/gallery-12.jpg" alt="Gallery Image" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </div>
                </div>
            </div>

            <!-- Hair Stylists working here -->
            <div class="p-8 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-6">
                <span class="os-badge text-xs font-mono font-bold uppercase tracking-wider text-[#c9512d] block">(03) Hair Artists</span>
                <h2 class="os-h2 text-xl font-bold uppercase tracking-tight font-display text-stone-900 border-b border-stone-100 pb-3">Hair Artists di Studio Ini</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    @forelse($stylists as $s)
                        <div class="border border-stone-200 rounded-2xl p-6 bg-stone-50/50 flex items-center space-x-4 hover:border-[#c9512d]/40 transition">
                            <div class="w-16 h-16 rounded-full overflow-hidden border border-stone-200 bg-white flex items-center justify-center font-display font-bold text-stone-400 text-xl shrink-0">
                                {{ collect(explode(' ', $s->name))->map(fn($n) => substr($n, 0, 1))->join('') }}
                            </div>
                            <div>
                                <h4 class="font-bold text-stone-900 text-sm font-display uppercase tracking-tight">{{ $s->name }}</h4>
                                <p class="text-[10px] text-[#c9512d] uppercase font-bold tracking-wider block mt-0.5 font-mono">{{ $s->specialization }}</p>
                                <div class="flex items-center space-x-1 mt-2 text-xs font-mono font-bold text-stone-700">
                                    <svg class="w-3 h-3 text-[#c9512d] fill-current inline" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    <span>{{ number_format($s->rating, 1) }} Rating</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-stone-400 text-xs py-4 font-mono">Belum ada stylist aktif terdaftar di studio ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Side: Service Menu List & Map Embed -->
        <div class="space-y-12">
            <!-- Service List Menu -->
            <div class="p-8 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-6">
                <span class="os-badge text-xs font-mono font-bold uppercase tracking-wider text-[#c9512d] block">Menu Layanan</span>
                <h2 class="os-h2 text-xl font-bold uppercase tracking-tight font-display text-stone-900 border-b border-stone-100 pb-3">Daftar Treatment</h2>
                
                @forelse($servicesByCategory as $category => $items)
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-[10px] font-bold uppercase tracking-widest text-[#c9512d] bg-[#faede7] px-3 py-1 rounded-md border border-[#c9512d]/20 inline-block font-mono font-display">
                                {{ $category }}
                            </h3>
                            @if(!empty($categoryInfo[$category]['last_order_time']))
                                <span class="text-[9px] font-mono font-bold px-2 py-0.5 rounded-md inline-flex items-center gap-1 {{ ($categoryInfo[$category]['is_past_today'] ?? false) ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Last Order: {{ substr($categoryInfo[$category]['last_order_time'], 0, 5) }} WIB
                                    @if($categoryInfo[$category]['is_past_today'] ?? false)
                                        <span class="text-rose-600 font-bold ml-0.5">(Tutup Hari Ini)</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                        <div class="space-y-3 border-l-2 border-stone-200 pl-4 py-1 font-sans">
                            @foreach($items as $s)
                                <div class="flex justify-between items-start text-xs">
                                    <div class="space-y-0.5">
                                        <h4 class="font-bold text-stone-900 uppercase font-display">{{ $s['name'] }}</h4>
                                        <span class="text-[10px] font-mono text-stone-400 block">{{ $s['duration'] }} Menit</span>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-[#c9512d]">
                                        Rp {{ number_format($s['price'], 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-stone-400 text-xs py-4 font-mono">Belum ada layanan aktif di studio ini.</p>
                @endforelse

                <div class="pt-2">
                    <a href="{{ route('booking.index', ['outlet_id' => $outlet->id]) }}" class="w-full inline-flex items-center justify-center py-3 bg-[#c9512d] hover:bg-[#b74423] text-white font-mono font-bold uppercase tracking-wider rounded-xl transition text-xs shadow-2xs">
                        Pesan Sekarang &rarr;
                    </a>
                </div>
            </div>

            <!-- Map View Section -->
            <div class="p-8 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <span class="os-badge text-xs font-mono font-bold uppercase tracking-wider text-[#c9512d] block">Lokasi &amp; Navigasi</span>
                    <span class="os-val text-[11px] font-mono text-stone-500">{{ $outlet->latitude ?? '-6.911558' }}, {{ $outlet->longitude ?? '107.623485' }}</span>
                </div>
                <h2 class="os-h2 text-xl font-bold uppercase tracking-tight font-display text-stone-900 border-b border-stone-100 pb-3">Titik Maps &amp; Peta Interaktif</h2>
                
                <div class="rounded-2xl overflow-hidden h-64 border border-stone-200 shadow-2xs">
                    <iframe 
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade"
                        src="{{ $outlet->google_maps_embed_url }}"
                        title="Peta Lokasi {{ $outlet->name }}">
                    </iframe>
                </div>
                
                <div class="pt-2">
                    <a href="{{ $outlet->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center py-3 border border-stone-200 text-xs font-mono font-bold uppercase tracking-wider text-stone-700 hover:text-[#c9512d] hover:border-[#c9512d] rounded-xl hover:bg-stone-50 transition gap-1.5">
                        <span>Buka di Google Maps</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
