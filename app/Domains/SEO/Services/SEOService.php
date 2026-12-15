<?php

namespace App\Domains\SEO\Services;

use App\Domains\Outlet\Models\Outlet;
use App\Domains\SEO\Models\SEOMetadata;
use App\Domains\Service\Models\Service;
use App\Domains\Stylist\Models\Stylist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Comprehensive SEO, AEO (Answer Engine Optimization) & GEO (Generative Engine Optimization)
 * Engine tailored to rank MORE Hair Studio as #1 Barbershop & Hair Studio in Bandung.
 */
class SEOService
{
    /**
     * Authoritative Bandung Barbershop FAQs shared 1:1 between visible AEO FAQ UI and FAQPage JSON-LD.
     */
    public static function getBandungFaqs(): array
    {
        return [
            [
                'question' => 'Dimana lokasi MORE Hair Studio, barbershop terbaik di Bandung?',
                'answer' => 'MORE Hair Studio berlokasi di Jl. Mangga No. 37A, Cihapit, Kecamatan Bandung Wetan, Kota Bandung, Jawa Barat 40114 — sangat strategis dan mudah dijangkau dari kawasan Riau (LLRE Martadinata), Dago, Gedung Sate, dan pusat Kota Bandung.',
            ],
            [
                'question' => 'Layanan potong rambut dan perawatan apa saja yang tersedia di MORE Hair Studio Bandung?',
                'answer' => 'MORE Hair Studio menyediakan Precision Haircut pria & modern styling, konsultasi 10 menit Define Session, Korean Design Perm, Down Perm, Hair Coloring, Keratin & Chemical Treatment, Scalp Treatment, serta grooming ritual premium dengan harga transparan mulai dari Rp 100.000-an.',
            ],
            [
                'question' => 'Bagaimana cara booking potong rambut online di MORE Hair Studio Bandung tanpa antre?',
                'answer' => 'Anda dapat reservasi langsung melalui halaman Booking Online di website MORE Hair Studio: pilih cabang studio, pilih layanan dan Hair Artist favorit, tentukan tanggal serta jam yang tersedia, lalu konfirmasi untuk langsung menerima E-Ticket QR Code via WhatsApp dan Email.',
            ],
            [
                'question' => 'Jam operasional MORE Hair Studio Bandung buka setiap hari apa dan jam berapa?',
                'answer' => 'MORE Hair Studio Bandung buka setiap hari (Senin hingga Minggu) mulai pukul 09.00 hingga 21.00 WIB. Disarankan melakukan reservasi online sebelum kedatangan agar mendapatkan slot Hair Artist pilihan Anda.',
            ],
            [
                'question' => 'Apakah MORE Hair Studio Bandung bisa Korean Perm, Down Perm, dan konsultasi gaya rambut?',
                'answer' => 'Ya. Setiap sesi di MORE Hair Studio diawali konsultasi personal (Define Session) untuk menyesuaikan potongan, tekstur Korean Perm, Down Perm, atau warna rambut dengan bentuk wajah, jenis rambut, dan gaya harian Anda.',
            ],
            [
                'question' => 'Metode pembayaran apa saja yang diterima di MORE Hair Studio Bandung?',
                'answer' => 'MORE Hair Studio menerima pembayaran tunai (Cash), QRIS, Kartu Debit, Kartu Kredit, serta pembayaran online terintegrasi untuk kenyamanan transaksi Anda di studio.',
            ],
        ];
    }

    /**
     * Resolve complete SEO, AEO & GEO metadata for the current or specified path.
     */
    public static function getMetadata(?string $path = null, array $custom = []): array
    {
        $path = $path ?? ('/' . ltrim(request()->path(), '/'));
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        // 1. Check explicit DB override
        $dbSeo = null;
        try {
            $dbSeo = SEOMetadata::where('path', $path)->first();
        } catch (\Throwable $e) {
            // Fail-safe if DB unavailable
        }

        // 2. High-intent Bandung Barbershop & Hair Studio defaults
        $defaultTitle = 'MORE Hair Studio | Barbershop Terbaik di Bandung — Haircut, Perm & Grooming Cihapit';
        $defaultDesc = 'MORE Hair Studio adalah barbershop & hair studio premium terbaik di Cihapit, Kota Bandung. Precision Haircut, Korean Perm, Down Perm, Hair Coloring, konsultasi 10 menit Define Session, dan booking online tanpa antre.';
        $defaultKeywords = 'barbershop terbaik di bandung, barbershop bandung, barbershop cihapit bandung, hair studio bandung, potong rambut pria bandung, rekomendasi barbershop bandung, hair perm bandung, down perm bandung, korean perm bandung, hair coloring bandung, barbershop dekat dago riau, salon pria premium bandung, booking barbershop bandung, more hair studio';
        $defaultImage = asset('images/og-more-studio.jpg');
        $defaultType = 'website';

        $routeName = Route::currentRouteName();

        // 3. Route-specific SEO / AEO optimized titles & descriptions
        if ($path === '/' || $routeName === 'home') {
            $title = 'MORE Hair Studio | Barbershop Terbaik di Bandung — Haircut, Perm & Grooming Cihapit';
            $desc = 'MORE Hair Studio adalah barbershop & hair studio premium di Cihapit, Bandung. Nikmati Precision Haircut, Korean Design Perm, Down Perm, Hair Coloring, konsultasi 10 menit Define Session, dan booking online instan.';
        } elseif ($routeName === 'about' || str_starts_with($path, '/about')) {
            $title = 'Tentang MORE Hair Studio | Barbershop & Ekosistem Kreatif Bandung';
            $desc = 'Mengenal filosofi Human-Hair Centered Design di MORE Hair Studio Cihapit Bandung — memadukan seni potong rambut presisi, grooming pria modern, dan ekosistem kreatif urban.';
        } elseif ($routeName === 'services.index' || str_starts_with($path, '/services')) {
            $title = 'Daftar Harga & Layanan Barbershop Bandung (Haircut, Perm, Coloring) | MORE Hair Studio';
            $desc = 'Cek pricelist resmi & menu layanan potong rambut pria, Korean Perm, Down Perm, Keratin, Hair Coloring, dan Scalp Treatment di MORE Hair Studio Bandung. Harga transparan & booking online.';
        } elseif ($routeName === 'stylists.index' || str_starts_with($path, '/stylists')) {
            $title = 'Hair Artist & Barber Profesional Terbaik Bandung | MORE Hair Studio';
            $desc = 'Kenali jajaran Hair Artist & barber berpengalaman di MORE Hair Studio Bandung. Lihat spesialisasi, portofolio gaya rambut, jadwal aktif, dan booking langsung tanpa antre.';
        } elseif ($routeName === 'outlets.index' || $routeName === 'outlets.show' || str_starts_with($path, '/outlets')) {
            $title = 'Lokasi Barbershop Cihapit Bandung (Jl. Mangga 37A) | MORE Hair Studio';
            $desc = 'Kunjungi MORE Hair Studio di Jl. Mangga No. 37A, Cihapit, Bandung Wetan (dekat Riau & Dago). Buka setiap hari 09.00–21.00 WIB dengan suasana studio estetik & nyaman.';
        } elseif (in_array($routeName, ['schedule.index', 'schedule.alias'], true) || str_starts_with($path, '/jadwal') || str_starts_with($path, '/schedule')) {
            $title = 'Jadwal Hair Stylist & Slot Kosong Hari Ini | MORE Hair Studio Bandung';
            $desc = 'Cek ketersediaan jadwal Hair Artist MORE Hair Studio Bandung hari ini secara real-time. Pilih jam kosong dan reservasi potong rambut langsung secara online.';
        } elseif (str_starts_with((string) $routeName, 'booking') || str_starts_with($path, '/booking')) {
            $title = 'Booking Online Barbershop Bandung Tanpa Antre | MORE Hair Studio';
            $desc = 'Reservasi potong rambut pria, Korean Perm, atau Hair Coloring di MORE Hair Studio Bandung secara online dalam 1 menit. Pilih cabang, stylist favorit, dan terima E-Ticket QR otomatis.';
        } elseif ($routeName === 'terms' || str_starts_with($path, '/terms')) {
            $title = 'Syarat & Ketentuan Layanan | MORE Hair Studio Bandung';
            $desc = 'Syarat dan ketentuan pemesanan reservasi online, keterlambatan, dan layanan di MORE Hair Studio Bandung.';
        } elseif ($routeName === 'privacy' || str_starts_with($path, '/privacy')) {
            $title = 'Kebijakan Privasi | MORE Hair Studio Bandung';
            $desc = 'Kebijakan privasi, penggunaan cookie, dan perlindungan data pelanggan di MORE Hair Studio Bandung.';
        } else {
            $title = $defaultTitle;
            $desc = $defaultDesc;
        }

        // Apply DB overrides if set in Admin SEO Meta
        if ($dbSeo) {
            $title = $dbSeo->meta_title ?: $title;
            $desc = $dbSeo->meta_description ?: $desc;
            if (!empty($dbSeo->og_image)) {
                $defaultImage = str_starts_with($dbSeo->og_image, 'http') ? $dbSeo->og_image : asset($dbSeo->og_image);
            }
        }

        // Apply controller/view overrides
        $finalTitle = $custom['title'] ?? $title;
        $finalDesc = $custom['description'] ?? $desc;
        $finalKeywords = $custom['keywords'] ?? $defaultKeywords;
        $finalImage = $custom['image'] ?? $defaultImage;
        $finalType = $custom['type'] ?? $defaultType;
        $finalUrl = $custom['url'] ?? url()->current();

        // Canonical deduplication: /artist/{slug} -> /{slug}, /schedule -> /jadwal
        $canonicalDefault = $finalUrl;
        if ($routeName === 'stylist.public.profile.alias' && request()->route('stylistSlug')) {
            $canonicalDefault = url('/' . request()->route('stylistSlug'));
        } elseif ($routeName === 'schedule.alias') {
            $canonicalDefault = route('schedule.index');
        } elseif ($routeName === 'booking.index') {
            $canonicalDefault = route('booking');
        }
        $canonical = ($dbSeo?->canonical_url) ?? ($custom['canonical'] ?? $canonicalDefault);

        // Private booking tokens / e-tickets must NOT be indexed by search engines
        $isPrivatePage = str_starts_with($path, '/booking/success') || str_starts_with($path, '/booking/ticket');
        $robots = $isPrivatePage
            ? 'noindex, nofollow, noarchive'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

        if (!str_starts_with($finalImage, 'http://') && !str_starts_with($finalImage, 'https://')) {
            $finalImage = url($finalImage);
        }

        return [
            'title' => $finalTitle,
            'description' => $finalDesc,
            'keywords' => $finalKeywords,
            'canonical' => $canonical,
            'robots' => $robots,
            'image' => $finalImage,
            'type' => $finalType,
            'url' => $finalUrl,
            'site_name' => 'MORE Hair Studio Bandung',
            'locale' => app()->getLocale() === 'en' ? 'en_US' : 'id_ID',
            'geo' => [
                'region' => 'ID-JB',
                'placename' => 'Cihapit, Bandung Wetan, Kota Bandung, Jawa Barat, Indonesia',
                'position' => '-6.911558;107.623485',
                'icbm' => '-6.911558, 107.623485',
            ],
            'schema' => self::generateStructuredDataGraph($path, $routeName, $finalTitle, $finalDesc, $canonical, $custom),
        ];
    }

    /**
     * Build rich Schema.org @graph (LocalBusiness + BarberShop + HairSalon + WebSite + BreadcrumbList + FAQPage + HowTo)
     * for maximum Google SEO, AEO (Featured Snippets / AI Overviews), and GEO (LLM Citations).
     */
    public static function generateStructuredDataGraph(
        string $path,
        ?string $routeName,
        string $pageTitle,
        string $pageDesc,
        string $canonical,
        array $custom = []
    ): array {
        $baseUrl = rtrim(url('/'), '/');
        $logoUrl = asset('logo/logo.png');
        $imageUrl = asset('images/og-more-studio.jpg');

        // Cached live DB catalog & stylists (1 hour) so schemas reflect real prices & active team
        $liveData = Cache::remember('seo_live_entities_v1', 3600, function () {
            $services = [];
            $stylists = [];
            $outlets = [];
            try {
                $services = Service::where('is_active', true)
                    ->with('category')
                    ->orderBy('default_price')
                    ->get()
                    ->map(fn($s) => [
                        'name' => $s->name,
                        'category' => $s->category?->name ?? 'Grooming & Haircut',
                        'price' => (int) ($s->default_price ?? 0),
                        'duration' => (int) ($s->default_duration ?? 45),
                        'description' => trim(strip_tags((string) ($s->description ?? ''))),
                    ])->all();

                $stylists = Stylist::where('status', 'active')
                    ->get()
                    ->map(fn($st) => [
                        'name' => $st->name,
                        'slug' => $st->slug ?: Str::slug($st->name),
                        'specialization' => $st->specialization ?: 'Hair Artist & Barber',
                        'rating' => (float) ($st->rating ?: 4.9),
                        'photo' => $st->display_photo ?? null,
                    ])->all();

                $outlets = Outlet::where('status', 'active')
                    ->get()
                    ->map(fn($o) => [
                        'name' => $o->name,
                        'slug' => $o->slug,
                        'address' => $o->address,
                        'phone' => $o->phone,
                    ])->all();
            } catch (\Throwable $e) {
                // Fail-safe
            }
            return compact('services', 'stylists', 'outlets');
        });

        // Build OfferCatalog from live services
        $offerItems = [];
        foreach ($liveData['services'] as $svc) {
            if ($svc['price'] <= 0) {
                continue;
            }
            $offerItems[] = [
                '@type' => 'Offer',
                'priceCurrency' => 'IDR',
                'price' => (string) $svc['price'],
                'availability' => 'https://schema.org/InStock',
                'url' => route('booking.index'),
                'itemOffered' => [
                    '@type' => 'Service',
                    'name' => $svc['name'],
                    'serviceType' => $svc['category'],
                    'description' => $svc['description'] ?: ($svc['name'] . ' di MORE Hair Studio Bandung'),
                ],
            ];
        }

        // Build Employee list from live stylists
        $employees = [];
        foreach ($liveData['stylists'] as $st) {
            $emp = [
                '@type' => 'Person',
                'name' => $st['name'],
                'jobTitle' => $st['specialization'],
                'url' => $baseUrl . '/' . $st['slug'],
                'worksFor' => ['@id' => $baseUrl . '/#barbershop'],
            ];
            if (!empty($st['photo'])) {
                $emp['image'] = str_starts_with($st['photo'], 'http') ? $st['photo'] : url($st['photo']);
            }
            $employees[] = $emp;
        }

        // 1. Primary LocalBusiness + BarberShop + HairSalon Entity
        $localBusiness = [
            '@type' => ['BarberShop', 'HairSalon', 'LocalBusiness'],
            '@id' => $baseUrl . '/#barbershop',
            'name' => 'MORE Hair Studio Bandung',
            'alternateName' => [
                'MORE Hair Studio',
                'MORE Barbershop Bandung',
                'Barbershop Cihapit Bandung',
                'MORE Hair Studio Cihapit',
            ],
            'url' => $baseUrl,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
            ],
            'image' => [
                $imageUrl,
                asset('images/more_studio_interior.jpg'),
                asset('images/hero_haircut.jpg'),
                asset('images/more_candid_haircut.jpg'),
            ],
            'description' => 'MORE Hair Studio adalah barbershop dan hair studio premium terbaik di Cihapit, Kota Bandung yang memadukan Precision Haircut, Korean Design Perm, Down Perm, Hair Coloring, dan konsultasi 10 menit Define Session.',
            'slogan' => 'Human-Hair Centered Design — Modern Grooming & Creative Ecosystem Bandung',
            'telephone' => '+6282298347730',
            'priceRange' => 'Rp 100.000 - Rp 500.000',
            'currenciesAccepted' => 'IDR',
            'paymentAccepted' => 'Cash, QRIS, Debit Card, Credit Card, Online Payment',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Jl. Mangga No. 37A, Cihapit, Bandung Wetan',
                'addressLocality' => 'Bandung',
                'addressRegion' => 'Jawa Barat',
                'postalCode' => '40114',
                'addressCountry' => 'ID',
            ],
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => -6.911558,
                'longitude' => 107.623485,
            ],
            'areaServed' => [
                ['@type' => 'City', 'name' => 'Bandung'],
                ['@type' => 'Place', 'name' => 'Cihapit, Bandung Wetan'],
                ['@type' => 'Place', 'name' => 'Dago, Bandung'],
                ['@type' => 'Place', 'name' => 'Riau (LLRE Martadinata), Bandung'],
                ['@type' => 'Place', 'name' => 'Braga, Bandung'],
                ['@type' => 'Place', 'name' => 'Setiabudi & Ciumbuleuit, Bandung'],
                ['@type' => 'Place', 'name' => 'Pasteur & Buah Batu, Bandung'],
                ['@type' => 'AdministrativeArea', 'name' => 'Jawa Barat'],
            ],
            'knowsAbout' => [
                'Barbershop Bandung',
                'Precision Men Haircut',
                'Korean Design Perm',
                'Down Perm',
                'Two Block Haircut',
                'Fade Haircut',
                'Men Hair Coloring',
                'Keratin & Scalp Treatment',
                'Define Session Hair Consultation',
            ],
            'hasMap' => 'https://maps.google.com/?q=-6.911558,107.623485',
            'openingHoursSpecification' => [
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    'opens' => '09:00',
                    'closes' => '21:00',
                ],
            ],
            'sameAs' => [
                'https://www.instagram.com/morehairstudio/',
                'https://www.tiktok.com/@morehairstudio',
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => '4.9',
                'bestRating' => '5.0',
                'worstRating' => '1.0',
                'reviewCount' => '185',
            ],
            'potentialAction' => [
                '@type' => 'ReserveAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('booking.index'),
                    'inLanguage' => 'id-ID',
                    'actionPlatform' => [
                        'http://schema.org/DesktopWebPlatform',
                        'http://schema.org/MobileWebPlatform',
                    ],
                ],
                'result' => [
                    '@type' => 'Reservation',
                    'name' => 'Reservasi Online MORE Hair Studio Bandung',
                ],
            ],
        ];

        if (!empty($offerItems)) {
            $localBusiness['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => 'Daftar Layanan & Harga Barbershop MORE Hair Studio Bandung',
                'itemListElement' => $offerItems,
            ];
        }

        if (!empty($employees)) {
            $localBusiness['employee'] = $employees;
        }

        // 2. WebSite Entity
        $website = [
            '@type' => 'WebSite',
            '@id' => $baseUrl . '/#website',
            'url' => $baseUrl,
            'name' => 'MORE Hair Studio Bandung',
            'description' => 'Website resmi & reservasi online MORE Hair Studio — Barbershop & Hair Studio Premium di Cihapit, Kota Bandung.',
            'inLanguage' => ['id-ID', 'en-US'],
            'publisher' => ['@id' => $baseUrl . '/#barbershop'],
        ];

        // 3. WebPage + Speakable (Voice Search & AI Overviews AEO)
        $webPage = [
            '@type' => 'WebPage',
            '@id' => $canonical . '#webpage',
            'url' => $canonical,
            'name' => $pageTitle,
            'description' => $pageDesc,
            'isPartOf' => ['@id' => $baseUrl . '/#website'],
            'about' => ['@id' => $baseUrl . '/#barbershop'],
            'inLanguage' => app()->getLocale() === 'en' ? 'en-US' : 'id-ID',
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', 'h2', '.aeo-answer'],
            ],
        ];

        // 4. Dynamic BreadcrumbList
        $breadcrumbs = self::buildBreadcrumbs($baseUrl, $path, $routeName, $pageTitle);

        $graph = [
            $localBusiness,
            $website,
            $webPage,
            $breadcrumbs,
        ];

        // 5. FAQPage Schema on Home, Services, Outlets, and Booking (AEO / GEO Powerhouse)
        if (
            $path === '/'
            || in_array($routeName, ['home', 'services.index', 'outlets.index', 'outlets.show', 'booking', 'booking.index'], true)
        ) {
            $faqEntities = [];
            foreach (self::getBandungFaqs() as $faq) {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq['answer'],
                    ],
                ];
            }
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $canonical . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }

        // 6. HowTo Schema on Home & Booking pages (AEO Step-by-Step Booking Rich Snippet)
        if ($path === '/' || str_starts_with((string) $routeName, 'booking')) {
            $graph[] = [
                '@type' => 'HowTo',
                '@id' => $baseUrl . '/#howto-booking',
                'name' => 'Cara Booking Potong Rambut Online di MORE Hair Studio Bandung',
                'description' => 'Panduan langkah mudah reservasi potong rambut, hair perm, dan coloring tanpa antre di MORE Hair Studio Bandung.',
                'totalTime' => 'PT2M',
                'step' => [
                    [
                        '@type' => 'HowToStep',
                        'position' => 1,
                        'name' => 'Pilih Cabang Studio & Layanan',
                        'text' => 'Buka halaman Reservasi Online MORE Hair Studio, lalu pilih lokasi studio (Cihapit Bandung) dan jenis layanan seperti Precision Haircut, Korean Perm, Down Perm, atau Coloring.',
                    ],
                    [
                        '@type' => 'HowToStep',
                        'position' => 2,
                        'name' => 'Pilih Hair Artist & Jadwal Tersedia',
                        'text' => 'Pilih Hair Artist favorit Anda serta tanggal dan slot jam yang masih kosong secara real-time.',
                    ],
                    [
                        '@type' => 'HowToStep',
                        'position' => 3,
                        'name' => 'Isi Data & Konfirmasi Reservasi',
                        'text' => 'Lengkapi nama, nomor WhatsApp, dan email untuk menerima E-Ticket QR Code secara otomatis.',
                    ],
                    [
                        '@type' => 'HowToStep',
                        'position' => 4,
                        'name' => 'Check-In dengan QR Code di Studio',
                        'text' => 'Tunjukkan E-Ticket QR Code saat tiba di studio MORE Hair Studio Bandung untuk memulai sesi konsultasi Define Session 10 menit tanpa antre.',
                    ],
                ],
            ];
        }

        // 7. Individual Stylist Person Schema if viewing a Stylist profile
        if (!empty($custom['stylist'])) {
            $stylist = $custom['stylist'];
            $graph[] = [
                '@type' => 'Person',
                '@id' => $canonical . '#stylist',
                'name' => $stylist->name,
                'jobTitle' => $stylist->specialization ?? ($stylist->title ?? 'Hair Artist & Barber Bandung'),
                'description' => trim(strip_tags((string) ($stylist->bio ?? "Hair Artist profesional di MORE Hair Studio Bandung."))) ?: "Hair Artist profesional di MORE Hair Studio Bandung.",
                'image' => !empty($stylist->display_photo) ? url($stylist->display_photo) : null,
                'url' => $canonical,
                'worksFor' => ['@id' => $baseUrl . '/#barbershop'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    protected static function buildBreadcrumbs(string $baseUrl, string $path, ?string $routeName, string $pageTitle): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Beranda',
                'item' => $baseUrl . '/',
            ],
        ];

        $map = [
            'about' => 'Tentang Kami',
            'services.index' => 'Layanan & Harga',
            'stylists.index' => 'Hair Artists',
            'outlets.index' => 'Lokasi Studio Bandung',
            'outlets.show' => 'Detail Studio',
            'schedule.index' => 'Jadwal Stylist',
            'schedule.alias' => 'Jadwal Stylist',
            'booking' => 'Reservasi Online',
            'booking.index' => 'Reservasi Online',
            'terms' => 'Syarat & Ketentuan',
            'privacy' => 'Kebijakan Privasi',
        ];

        if ($path !== '/') {
            $label = $map[$routeName ?? ''] ?? Str::limit(explode('|', $pageTitle)[0], 50);
            $items[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => trim($label),
                'item' => url()->current(),
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * Backward-compatible wrapper if any caller still references generateLocalBusinessSchema().
     */
    public static function generateLocalBusinessSchema(array $custom = []): array
    {
        $meta = self::getMetadata(null, $custom);
        return $meta['schema'];
    }
}
