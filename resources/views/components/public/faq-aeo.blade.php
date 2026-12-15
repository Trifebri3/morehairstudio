@php
    $faqs = \App\Domains\SEO\Services\SEOService::getBandungFaqs();
@endphp

<!-- AEO & GEO Authoritative FAQ Section (Synced 1:1 with FAQPage JSON-LD) -->
<section id="faq" class="py-16 sm:py-20 bg-[#fafaf9] border-t border-stone-200/80" aria-labelledby="faq-heading">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12">
            <span class="inline-block text-[11px] font-semibold uppercase tracking-[0.2em] text-[#c9512d] mb-2">
                Informasi &amp; Pertanyaan Populer
            </span>
            <h2 id="faq-heading" class="text-2xl sm:text-3xl font-bold text-stone-900 tracking-tight">
                Pertanyaan Seputar MORE Hair Studio Bandung
            </h2>
            <p class="text-xs sm:text-sm text-stone-500 mt-2.5 leading-relaxed">
                Jawaban cepat seputar lokasi barbershop Cihapit Bandung, layanan potong rambut &amp; Korean perm, jam buka, hingga cara reservasi online tanpa antre.
            </p>
        </div>

        <div class="space-y-3" x-data="{ openIndex: 0 }">
            @foreach($faqs as $idx => $faq)
                <div class="bg-white border border-stone-200 rounded-2xl overflow-hidden transition duration-200"
                     :class="openIndex === {{ $idx }} ? 'border-[#c9512d]/40 shadow-sm' : 'hover:border-stone-300'">
                    <button type="button"
                            @click="openIndex = openIndex === {{ $idx }} ? -1 : {{ $idx }}"
                            :aria-expanded="openIndex === {{ $idx }}"
                            class="w-full px-5 sm:px-6 py-4 sm:py-5 text-left flex items-center justify-between gap-4">
                        <h3 class="text-sm sm:text-base font-semibold text-stone-900 leading-snug">
                            {{ $faq['question'] }}
                        </h3>
                        <span class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 transition-transform duration-200"
                              :class="openIndex === {{ $idx }} ? 'bg-[#faede7] text-[#c9512d] rotate-180' : 'bg-stone-100 text-stone-500'">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </button>

                    <div x-show="openIndex === {{ $idx }}"
                         x-transition
                         class="px-5 sm:px-6 pb-5 pt-0">
                        <p class="aeo-answer text-xs sm:text-sm text-stone-600 leading-relaxed border-t border-stone-100 pt-3.5">
                            {{ $faq['answer'] }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('booking.index') }}"
               class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#c9512d] hover:bg-[#b74423] text-white text-xs sm:text-sm font-semibold transition shadow-sm">
                <span>Booking Online Sekarang</span>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
    </div>
</section>
