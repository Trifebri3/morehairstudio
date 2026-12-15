<!-- First-Party Cookie Consent & Real Customer Behavioral Telemetry -->
<div
    x-data="{
        showConsent: !localStorage.getItem('morehair_cookie_consent'),
        acceptAll() {
            const vid = window.__moreEnsureVisitorId();
            document.cookie = 'morehair_cookie_consent=accepted; path=/; max-age=' + (60*60*24*365) + '; SameSite=Lax';
            document.cookie = 'morehair_vid=' + encodeURIComponent(vid) + '; path=/; max-age=' + (60*60*24*365) + '; SameSite=Lax';
            localStorage.setItem('morehair_cookie_consent', 'accepted');
            this.showConsent = false;
            if (window.__moreTelemetryStart) {
                window.__moreTelemetryStart(true);
            }
        },
        declineAll() {
            document.cookie = 'morehair_cookie_consent=declined; path=/; max-age=' + (60*60*24*365) + '; SameSite=Lax';
            localStorage.setItem('morehair_cookie_consent', 'declined');
            this.showConsent = false;
            if (window.__moreSendTelemetry) {
                window.__moreSendTelemetry('consent_declined', { consent_status: 'declined' });
            }
        }
    }"
    x-show="showConsent"
    x-transition:enter="transition ease-out duration-400"
    x-transition:enter-start="opacity-0 translate-y-6"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-6"
    class="fixed bottom-20 md:bottom-6 left-4 right-4 md:left-auto md:right-6 md:max-w-md bg-white border border-stone-200 text-stone-900 p-5 sm:p-6 rounded-2xl shadow-2xl z-50 space-y-4"
    style="display: none;"
>
    <div class="space-y-1.5">
        <h4 class="text-xs font-bold uppercase tracking-wider text-[#c9512d]">Pemberitahuan Cookie &amp; Privasi</h4>
        <p class="text-xs text-stone-600 leading-relaxed">
            Kami menggunakan cookie untuk merekam pola kunjungan, lokasi wilayah, perangkat, serta interaksi layanan guna meningkatkan pengalaman reservasi Anda sesuai <a href="{{ route('privacy') }}" class="underline text-[#c9512d] hover:text-[#b74423]">Kebijakan Privasi</a>.
        </p>
    </div>
    <div class="flex items-center justify-end space-x-3 text-xs font-bold pt-1">
        <button type="button" @click="declineAll" class="text-stone-500 hover:text-stone-900 transition px-3 py-1.5">Tolak</button>
        <button type="button" @click="acceptAll" class="bg-[#c9512d] text-white px-4 py-2 rounded-xl hover:bg-[#b74423] transition shadow-sm">Terima Semua</button>
    </div>
</div>

<script>
(function () {
    const ENDPOINT = "{{ route('telemetry.record') }}";
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return 'vid_' + window.crypto.randomUUID().replace(/-/g, '').slice(0, 20);
        }
        return 'vid_' + Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
    }

    window.__moreEnsureVisitorId = function () {
        let vid = localStorage.getItem('morehair_vid');
        if (!vid) {
            vid = generateUuid();
            localStorage.setItem('morehair_vid', vid);
        }
        return vid;
    };

    function getClientContext() {
        const params = new URLSearchParams(window.location.search);
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        let tz = '';
        try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}

        return {
            visitor_id: localStorage.getItem('morehair_vid') || null,
            consent_status: localStorage.getItem('morehair_cookie_consent') || 'pending',
            page_url: window.location.pathname + window.location.search,
            referrer: document.referrer || '',
            timezone: tz,
            language: navigator.language || '',
            screen_resolution: (window.screen ? window.screen.width + 'x' + window.screen.height : ''),
            viewport: window.innerWidth + 'x' + window.innerHeight,
            pixel_ratio: window.devicePixelRatio || 1,
            connection: conn && conn.effectiveType ? conn.effectiveType : '',
            utm_source: params.get('utm_source') || params.get('ref') || params.get('source') || '',
            utm_medium: params.get('utm_medium') || '',
            utm_campaign: params.get('utm_campaign') || ''
        };
    }

    window.__moreSendTelemetry = function (eventName, extra = {}, useBeacon = false) {
        const payload = Object.assign(getClientContext(), { event_name: eventName }, extra);
        if (useBeacon && navigator.sendBeacon) {
            try {
                const blob = new Blob([JSON.stringify(Object.assign(payload, { _token: CSRF }))], { type: 'application/json' });
                navigator.sendBeacon(ENDPOINT, blob);
                return;
            } catch (e) {}
        }
        try {
            fetch(ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF
                },
                body: JSON.stringify(payload),
                keepalive: true
            }).catch(() => {});
        } catch (e) {}
    };

    let started = false;
    let maxScroll = 0;
    let sentScroll50 = false;
    let sentScroll90 = false;
    const pageStartTs = Date.now();

    window.__moreTelemetryStart = function (justAccepted = false) {
        if (localStorage.getItem('morehair_cookie_consent') !== 'accepted') return;
        const vid = window.__moreEnsureVisitorId();
        document.cookie = 'morehair_cookie_consent=accepted; path=/; max-age=' + (60*60*24*365) + '; SameSite=Lax';
        document.cookie = 'morehair_vid=' + encodeURIComponent(vid) + '; path=/; max-age=' + (60*60*24*365) + '; SameSite=Lax';

        if (justAccepted) {
            window.__moreSendTelemetry('consent_accepted');
        } else {
            window.__moreSendTelemetry('page_metadata');
        }

        if (started) return;
        started = true;

        // Track scroll depth milestones (50% & 90%)
        window.addEventListener('scroll', function () {
            const docHeight = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
            const pct = Math.min(100, Math.round((window.scrollY / docHeight) * 100));
            if (pct > maxScroll) maxScroll = pct;
            if (!sentScroll50 && pct >= 50) {
                sentScroll50 = true;
                window.__moreSendTelemetry('scroll_milestone', { scroll_percent: 50, element_label: 'Scroll 50%' });
            }
            if (!sentScroll90 && pct >= 90) {
                sentScroll90 = true;
                window.__moreSendTelemetry('scroll_milestone', { scroll_percent: 90, element_label: 'Scroll 90%' });
            }
        }, { passive: true });

        // Track key CTA & outbound clicks (Booking, WhatsApp, Instagram, Maps, Services, Stylists)
        document.addEventListener('click', function (e) {
            const el = e.target.closest('a[href], button');
            if (!el) return;
            const href = (el.getAttribute('href') || '').trim();
            const label = (el.innerText || el.getAttribute('aria-label') || el.getAttribute('title') || '').trim().replace(/\s+/g, ' ').slice(0, 120);

            if (href && (href.includes('wa.me') || href.includes('whatsapp.com') || href.includes('instagram.com') || href.includes('maps.google') || href.includes('goo.gl/maps'))) {
                window.__moreSendTelemetry('outbound_click', { element_label: label || href, target_href: href });
                return;
            }

            if (
                href.includes('/booking') ||
                href.includes('/services') ||
                href.includes('/stylists') ||
                href.includes('/outlets') ||
                /reservasi|booking|pesan|konfirmasi|pilih/i.test(label)
            ) {
                window.__moreSendTelemetry('click_cta', { element_label: label || href, target_href: href });
            }
        }, true);

        // Record real time on page & max scroll when leaving
        let exitSent = false;
        function sendExit() {
            if (exitSent) return;
            exitSent = true;
            const durationSec = Math.max(1, Math.round((Date.now() - pageStartTs) / 1000));
            window.__moreSendTelemetry('page_exit', {
                duration_seconds: durationSec,
                scroll_percent: maxScroll
            }, true);
        }
        window.addEventListener('pagehide', sendExit);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') sendExit();
        });
    };

    if (localStorage.getItem('morehair_cookie_consent') === 'accepted') {
        window.__moreTelemetryStart(false);
    }
})();
</script>
