@extends('layouts.public')

@section('title', 'Penilaian & Testimoni Pelanggan — MORE Hair Studio')
@section('meta_description', 'Bagikan pengalaman dan penilaian kepuasan Anda setelah layanan di MORE Hair Studio.')

@section('content')
@php
    $serviceNames = $booking->items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan Studio';
    $submitted = session('review_submitted') || $existingReview !== null;
    $highlightOptions = [
        'Hasil Potongan Presisi',
        'Konsultasi Detail & Ramah',
        'Hair Artist Profesional',
        'Studio Bersih & Nyaman',
        'Pelayanan Tepat Waktu',
        'Styling Mudah Diatur',
    ];
@endphp

<section class="min-h-[82vh] bg-stone-50 py-12 sm:py-16 px-4 font-sans">
    <div class="max-w-xl mx-auto">
        {{-- Top Brand Header --}}
        <div class="text-center mb-8">
            <img src="{{ asset('logo/logo.png') }}" alt="MORE Hair Studio" class="h-10 mx-auto mb-3 object-contain">
            <span class="inline-block text-[11px] font-mono font-bold uppercase tracking-widest text-[#c9512d] bg-[#faede7] px-3 py-1 rounded-full">
                Verified Guest Feedback
            </span>
            <h1 class="text-2xl sm:text-3xl font-black text-stone-900 mt-3 tracking-tight">
                {{ $submitted ? 'Terima Kasih atas Testimoni Anda!' : 'Bagaimana Pengalaman Anda di MORE?' }}
            </h1>
            <p class="text-xs sm:text-sm text-stone-500 mt-1.5 leading-relaxed">
                {{ $submitted
                    ? 'Penilaian & testimoni Anda telah otomatis tersinkronisasi dan tayang di website resmi MORE Hair Studio.'
                    : 'Ulasan singkat Anda membantu kami terus menjaga kualitas layanan dan otomatis tampil sebagai testimoni terverifikasi di website MORE.' }}
            </p>
        </div>

        {{-- Verified Booking Summary Pill --}}
        <div class="bg-white border border-stone-200 rounded-2xl p-4 sm:p-5 mb-6 shadow-2xs">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 pb-3 mb-3">
                <div>
                    <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wider">Tamu Terverifikasi</p>
                    <p class="text-sm font-bold text-stone-900">{{ $booking->customer?->name ?? 'Pelanggan MORE' }}</p>
                </div>
                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-stone-100 text-stone-700">{{ $booking->booking_code }}</span>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div>
                    <span class="text-stone-400 block text-[11px]">Layanan</span>
                    <span class="font-semibold text-stone-800">{{ $serviceNames }}</span>
                </div>
                <div>
                    <span class="text-stone-400 block text-[11px]">Hair Artist</span>
                    <span class="font-semibold text-stone-800">{{ $booking->stylist?->name ?? 'MORE Hair Artist' }}</span>
                </div>
                <div>
                    <span class="text-stone-400 block text-[11px]">Cabang Studio</span>
                    <span class="font-semibold text-stone-800">{{ $booking->outlet?->name ?? 'MORE Hair Studio' }}</span>
                </div>
                <div>
                    <span class="text-stone-400 block text-[11px]">Tanggal Kunjungan</span>
                    <span class="font-semibold text-stone-800">{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : '-' }}</span>
                </div>
            </div>
        </div>

        @if($submitted && $existingReview)
            {{-- SUBMITTED STATE: Auto-synced confirmation + Google Review + Repeat Order CTAs --}}
            <div class="bg-white border border-emerald-200 rounded-2xl p-6 shadow-xs space-y-5">
                <div class="flex items-center gap-3 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-semibold">
                    <svg class="w-5 h-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Testimoni Anda sudah langsung tayang di halaman utama website MORE Hair Studio.</span>
                </div>

                <div class="p-4 rounded-xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="flex items-center gap-1 text-[#c9512d] text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            <span>{{ $i <= $existingReview->rating ? '★' : '☆' }}</span>
                        @endfor
                        <span class="text-xs font-bold text-stone-700 ml-2">{{ $existingReview->rating }}/5</span>
                    </div>
                    <p class="text-sm text-stone-700 italic leading-relaxed">&ldquo;{!! nl2br(e($existingReview->review)) !!}&rdquo;</p>
                </div>

                <div class="space-y-3 pt-2">
                    <a href="{{ $googleReviewUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full py-3.5 px-5 rounded-xl bg-[#0A3D91] hover:bg-[#082f72] text-white text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition shadow-xs">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                        </svg>
                        <span>Beri Juga Bintang 5 di Google Review</span>
                    </a>

                    <a href="{{ route('booking.index') }}"
                       class="w-full py-3.5 px-5 rounded-xl bg-[#c9512d] hover:bg-[#b04221] text-white text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition shadow-xs">
                        <span>Booking Kunjungan Berikutnya Tanpa Antre</span>
                    </a>

                    <a href="{{ route('home') }}#guest-reviews"
                       class="w-full py-3 px-5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold flex items-center justify-center transition">
                        Lihat Testimoni di Website MORE
                    </a>
                </div>
            </div>
        @else
            {{-- INTERACTIVE REVIEW & TESTIMONIAL FORM --}}
            <form method="POST" action="{{ route('review.store', ['token' => $booking->booking_token ?: $booking->booking_code]) }}"
                  x-data="{ rating: {{ (int) old('rating', 5) }}, selectedTags: [] }"
                  class="bg-white border border-stone-200 rounded-2xl p-6 shadow-xs space-y-6">
                @csrf

                @if($errors->any())
                    <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                        @foreach($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                {{-- 1. Star Rating Picker --}}
                <div class="text-center">
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 mb-3">
                        Tingkat Kepuasan Anda
                    </label>
                    <input type="hidden" name="rating" :value="rating">
                    <div class="inline-flex items-center gap-2">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button" @click="rating = {{ $star }}"
                                    class="w-11 h-11 rounded-xl border flex items-center justify-center text-2xl transition transform hover:scale-105"
                                    :class="rating >= {{ $star }} ? 'bg-[#faede7] border-[#c9512d] text-[#c9512d]' : 'bg-stone-50 border-stone-200 text-stone-300'">
                                ★
                            </button>
                        @endfor
                    </div>
                    <p class="text-xs font-semibold text-stone-600 mt-2"
                       x-text="rating === 5 ? 'Sangat Puas — Luar Biasa!' : (rating === 4 ? 'Puas — Hasil Rapi & Nyaman' : (rating === 3 ? 'Cukup Baik' : (rating === 2 ? 'Perlu Perbaikan' : 'Kurang Puas')))">
                    </p>
                </div>

                {{-- 2. Quick Highlights --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 mb-2.5">
                        Hal yang Paling Anda Sukai (Opsional)
                    </label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($highlightOptions as $opt)
                            <label class="cursor-pointer select-none">
                                <input type="checkbox" name="highlights[]" value="{{ $opt }}" class="peer sr-only">
                                <span class="inline-block px-3 py-1.5 rounded-full border border-stone-200 bg-stone-50 text-xs font-medium text-stone-600 peer-checked:bg-stone-900 peer-checked:text-white peer-checked:border-stone-900 transition">
                                    {{ $opt }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Testimonial Text --}}
                <div>
                    <label for="review-text" class="block text-xs font-bold uppercase tracking-wider text-stone-700 mb-2">
                        Testimoni &amp; Kesan Anda
                    </label>
                    <textarea id="review-text" name="review" rows="4" required minlength="5" maxlength="1200"
                              placeholder="Ceritakan pengalaman konsultasi, hasil potongan rambut, atau pelayanan Hair Artist Anda..."
                              class="w-full rounded-xl border border-stone-200 bg-stone-50 focus:bg-white focus:border-[#c9512d] focus:ring-0 px-4 py-3 text-sm text-stone-800 placeholder-stone-400 transition">{{ old('review') }}</textarea>
                    <p class="text-[11px] text-stone-400 mt-1.5">
                        Testimoni akan otomatis tampil pada bagian ulasan pelanggan terverifikasi di website MORE Hair Studio.
                    </p>
                </div>

                <button type="submit"
                        class="w-full py-3.5 px-6 rounded-xl bg-stone-900 hover:bg-[#c9512d] text-white text-sm font-bold tracking-wide transition shadow-xs">
                    Kirim Testimoni &amp; Penilaian
                </button>

                <div class="pt-3 border-t border-stone-100 text-center">
                    <p class="text-[11px] text-stone-500 mb-2">Ingin langsung menulis ulasan di Google Maps juga?</p>
                    <a href="{{ $googleReviewUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0A3D91] hover:underline">
                        <span>Buka Halaman Google Review MORE Hair Studio &rarr;</span>
                    </a>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection
