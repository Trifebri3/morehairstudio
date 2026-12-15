@extends('layouts.public')

@section('title', 'Review & Testimoni — MORE Hair Studio')
@section('meta_description', 'Berikan rating singkat dan testimoni Anda untuk MORE Hair Studio.')

@section('content')
@php
    $serviceNames = $booking->items->map(fn($i) => $i->service?->name)->filter()->implode(', ') ?: 'Layanan Studio';
    $submitted = session('review_submitted') || $existingReview !== null;
    $stylist = $booking->stylist;
    $stylistInitial = strtoupper(substr($stylist?->name ?? 'M', 0, 1));
    $quickChips = [
        'Potongan rapi & presisi',
        'Capster ramah & detail',
        'Studio bersih & nyaman',
        'Hasil sesuai ekspektasi',
    ];
@endphp

<section class="min-h-[78vh] bg-stone-50 py-10 sm:py-14 px-4 font-sans">
    <div class="max-w-md mx-auto space-y-5">
        {{-- Compact Brand Header --}}
        <div class="text-center">
            <img src="{{ asset('logo/logo.png') }}" alt="MORE Hair Studio" class="h-9 mx-auto mb-3 object-contain">
            <h1 class="text-xl sm:text-2xl font-black text-stone-900 tracking-tight">
                {{ $submitted ? 'Terima Kasih atas Ulasan Anda!' : 'Nilai Pengalaman Anda' }}
            </h1>
            <p class="text-xs text-stone-500 mt-1">
                {{ $submitted
                    ? 'Testimoni Anda langsung tampil di website resmi MORE Hair Studio.'
                    : 'Cukup 20 detik — otomatis tersinkron ke website MORE.' }}
            </p>
        </div>

        {{-- Auto-Selected Capster & Studio Card --}}
        <div class="bg-white border border-stone-200 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5">
            @if(!empty($stylist?->photo))
                <img src="{{ asset($stylist->photo) }}" alt="{{ $stylist->name }}" class="w-12 h-12 rounded-xl object-cover border border-stone-200 shrink-0">
            @else
                <div class="w-12 h-12 rounded-xl bg-stone-900 text-white font-bold text-base flex items-center justify-center shrink-0">
                    {{ $stylistInitial }}
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        Capster Terpilih Otomatis
                    </span>
                </div>
                <p class="text-sm font-bold text-stone-900 truncate mt-1">{{ $stylist?->name ?? 'MORE Hair Artist' }}</p>
                <p class="text-[11px] text-stone-500 truncate">
                    {{ $booking->outlet?->name ?? 'MORE Hair Studio' }} &bull; {{ $serviceNames }}
                </p>
            </div>
        </div>

        @if($submitted && $existingReview)
            {{-- SUBMITTED STATE --}}
            <div class="bg-white border border-emerald-200 rounded-2xl p-5 shadow-xs space-y-4">
                <div class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-semibold">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Testimoni untuk <strong>{{ $stylist?->name ?? 'MORE' }}</strong> sudah tayang di web!</span>
                </div>

                <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/80 space-y-1.5">
                    <div class="flex items-center gap-1 text-[#c9512d] text-base">
                        @for($i = 1; $i <= 5; $i++)
                            <span>{{ $i <= $existingReview->rating ? '★' : '☆' }}</span>
                        @endfor
                        <span class="text-xs font-bold text-stone-700 ml-1">{{ $existingReview->rating }}/5</span>
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 italic leading-relaxed">&ldquo;{!! nl2br(e($existingReview->review)) !!}&rdquo;</p>
                </div>

                <div class="space-y-2.5 pt-1">
                    <a href="{{ $googleReviewUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full py-3 px-4 rounded-xl bg-[#0A3D91] hover:bg-[#082f72] text-white text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                        </svg>
                        <span>Beri Bintang 5 di Google Review</span>
                    </a>
                    <a href="{{ route('booking.index') }}"
                       class="w-full py-3 px-4 rounded-xl bg-[#c9512d] hover:bg-[#b04221] text-white text-xs sm:text-sm font-bold flex items-center justify-center transition">
                        Booking Kunjungan Berikutnya
                    </a>
                    <a href="{{ route('home') }}#guest-reviews"
                       class="w-full py-2.5 px-4 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold flex items-center justify-center transition">
                        Lihat Testimoni di Web MORE
                    </a>
                </div>
            </div>
        @else
            {{-- ULTRA-SIMPLE 2-STEP REVIEW FORM --}}
            <form method="POST" action="{{ route('review.store', ['token' => $booking->booking_code ?: $booking->booking_token]) }}"
                  x-data="{ rating: {{ (int) old('rating', 5) }} }"
                  class="bg-white border border-stone-200 rounded-2xl p-5 shadow-xs space-y-5">
                @csrf

                @if($errors->any())
                    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                        @foreach($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                {{-- Step 1: Star Rating --}}
                <div class="text-center">
                    <p class="text-xs font-bold text-stone-700 mb-2.5">
                        Kasih rating untuk <span class="text-[#c9512d]">{{ $stylist?->name ?? 'MORE Hair Studio' }}</span>
                    </p>
                    <input type="hidden" name="rating" :value="rating">
                    <div class="inline-flex items-center gap-2">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button" @click="rating = {{ $star }}"
                                    class="w-11 h-11 rounded-xl border flex items-center justify-center text-2xl transition active:scale-95"
                                    :class="rating >= {{ $star }} ? 'bg-[#faede7] border-[#c9512d] text-[#c9512d]' : 'bg-stone-50 border-stone-200 text-stone-300'">
                                ★
                            </button>
                        @endfor
                    </div>
                    <p class="text-xs font-semibold text-stone-600 mt-1.5"
                       x-text="rating === 5 ? 'Sangat Puas!' : (rating === 4 ? 'Puas & Rapi' : (rating === 3 ? 'Cukup Baik' : (rating === 2 ? 'Kurang Maksimal' : 'Perlu Perbaikan')))">
                    </p>
                </div>

                {{-- Optional 1-Tap Chips --}}
                <div class="flex flex-wrap justify-center gap-1.5">
                    @foreach($quickChips as $chip)
                        <label class="cursor-pointer select-none">
                            <input type="checkbox" name="highlights[]" value="{{ $chip }}" class="peer sr-only">
                            <span class="inline-block px-2.5 py-1 rounded-full border border-stone-200 bg-stone-50 text-[11px] font-medium text-stone-600 peer-checked:bg-stone-900 peer-checked:text-white peer-checked:border-stone-900 transition">
                                {{ $chip }}
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Step 2: Simple Testimonial Input --}}
                <div>
                    <label for="review-text" class="block text-xs font-bold text-stone-700 mb-1.5">
                        Testimoni Singkat ({{ $booking->customer?->name ?? 'Anda' }})
                    </label>
                    <textarea id="review-text" name="review" rows="3" required minlength="5" maxlength="1200"
                              placeholder="Tulis kesan singkat hasil potongan atau pelayanan hari ini..."
                              class="w-full rounded-xl border border-stone-200 bg-stone-50 focus:bg-white focus:border-[#c9512d] focus:ring-0 px-3.5 py-2.5 text-sm text-stone-800 placeholder-stone-400 transition">{{ old('review') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full py-3.5 px-5 rounded-xl bg-stone-900 hover:bg-[#c9512d] text-white text-sm font-bold transition shadow-xs">
                    Kirim Testimoni Sekarang
                </button>

                <div class="pt-2 border-t border-stone-100 text-center">
                    <a href="{{ $googleReviewUrl }}" target="_blank" rel="noopener noreferrer"
                       class="text-xs font-semibold text-[#0A3D91] hover:underline">
                        Tulis juga di Google Review &rarr;
                    </a>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection
