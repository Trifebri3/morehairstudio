<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mime\Email as SymfonyEmail;
use Symfony\Component\Mime\Address as SymfonyAddress;

/**
 * Hidden IT Technical Diagnostics & Isolated Sandbox Console.
 *
 * STRICT ISOLATION RULES:
 * - Only accessible by authenticated `super_admin` (non-super_admin gets 404).
 * - NEVER writes to production business tables (bookings, customers, whatsapp_messages, email_logs, visit_logs).
 * - WhatsApp testing is HARDCODED & LOCKED strictly to 082129711623 (6282129711623).
 */
class ItConsoleController extends Controller
{
    /**
     * Hardcoded WhatsApp sandbox target number.
     * Server-side locked so real customers can NEVER be contacted from IT Console.
     */
    public const LOCKED_WA_DISPLAY = '082129711623';
    public const LOCKED_WA_E164 = '6282129711623';

    protected function ensureSuperAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(404);
        }
    }

    /**
     * Switch into Hidden IT Technical Workspace Mode (Super Admin Only).
     */
    public function enterItMode(Request $request)
    {
        $this->ensureSuperAdmin();
        $request->session()->put('it_console_mode', true);

        return redirect()->route('admin.it-console.index', [
            'section' => $request->query('section', 'overview'),
        ]);
    }

    /**
     * Switch back to standard Business / Studio Dashboard Mode.
     */
    public function exitItMode(Request $request)
    {
        $this->ensureSuperAdmin();
        $request->session()->forget('it_console_mode');

        return redirect()->route('admin.dashboard');
    }

    /**
     * Render the Hidden IT Technical Console.
     */
    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        // Keep IT workspace mode active when visiting IT Console directly
        $request->session()->put('it_console_mode', true);

        $allowedSections = ['overview', 'eticket', 'whatsapp', 'system', 'security', 'activity', 'telemetry', 'smtp', 'logs'];
        $activeSection = $request->query('section', 'overview');
        if (!in_array($activeSection, $allowedSections, true)) {
            $activeSection = 'overview';
        }

        $waInfo = $this->resolveWhatsAppDiagnostics();
        $systemInfo = $this->collectSystemSnapshot();
        $smtpInfo = $this->resolveSmtpDiagnostics();
        $slaSummary = \App\Services\SystemHealthService::getSlaSummary();
        $backupSummary = $this->collectBackupSummary();
        $securitySummary = $this->collectSecuritySummary();
        $activitySummary = $this->collectActivitySummary();

        return view('admin.it-console', [
            'activeSection' => $activeSection,
            'lockedWaDisplay' => self::LOCKED_WA_DISPLAY,
            'lockedWaE164' => self::LOCKED_WA_E164,
            'waInfo' => $waInfo,
            'systemInfo' => $systemInfo,
            'smtpInfo' => $smtpInfo,
            'slaSummary' => $slaSummary,
            'backupSummary' => $backupSummary,
            'securitySummary' => $securitySummary,
            'activitySummary' => $activitySummary,
            'adminEmail' => auth()->user()->email,
            'itAlertEmail' => \App\Services\ItReportAndAlertService::getRecipientEmail(),
            'metaPixelReady' => file_exists(resource_path('views/partials/meta-pixel.blade.php')),
            'storageLinked' => file_exists(public_path('storage')),
        ]);
    }

    /**
     * Probe active WhatsApp provider health/device info (READ-ONLY, zero DB writes).
     */
    public function probeWhatsApp(Request $request)
    {
        $this->ensureSuperAdmin();

        $requestedProvider = $request->input('provider', 'auto');
        $resolved = $this->resolveProviderCredentials($requestedProvider);

        if (!$resolved['configured']) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'provider' => $resolved['provider'],
                'latency_ms' => 0,
                'http_status' => null,
                'message' => 'Kredensial provider WhatsApp belum dikonfigurasi.',
                'details' => [
                    'source' => $resolved['source'],
                    'global_enabled' => $resolved['global_enabled'],
                ],
                'raw_response' => null,
            ]);
        }

        $start = microtime(true);

        try {
            if ($resolved['provider'] === 'fonnte') {
                $endpoint = 'https://api.fonnte.com/device';
                $response = Http::withoutVerifying()
                    ->timeout(15)
                    ->withHeaders(['Authorization' => $resolved['token']])
                    ->post($endpoint);

                $latencyMs = round((microtime(true) - $start) * 1000, 1);
                $payload = $response->json() ?? ['raw_body' => $response->body()];
                $ok = $response->successful() && (($payload['status'] ?? false) === true);

                return response()->json([
                    'success' => $ok,
                    'isolated' => true,
                    'provider' => 'fonnte',
                    'source' => $resolved['source'],
                    'endpoint' => $endpoint,
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'message' => $ok
                        ? 'Koneksi device Fonnte aktif & merespons normal.'
                        : ('Device Fonnte merespons gagal: ' . ($payload['reason'] ?? 'Unknown error')),
                    'raw_response' => $payload,
                ]);
            }

            if ($resolved['provider'] === 'cloud_api') {
                $version = $resolved['version'] ?: 'v20.0';
                $phoneNumberId = $resolved['phone_number_id'];
                $endpoint = "https://graph.facebook.com/{$version}/{$phoneNumberId}";

                $response = Http::withoutVerifying()
                    ->timeout(15)
                    ->withToken($resolved['token'])
                    ->get($endpoint);

                $latencyMs = round((microtime(true) - $start) * 1000, 1);
                $payload = $response->json() ?? ['raw_body' => $response->body()];
                $ok = $response->successful();

                return response()->json([
                    'success' => $ok,
                    'isolated' => true,
                    'provider' => 'cloud_api',
                    'source' => $resolved['source'],
                    'endpoint' => $endpoint,
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'message' => $ok
                        ? 'Meta WhatsApp Cloud API aktif & merespons normal.'
                        : ('Cloud API gagal: ' . ($payload['error']['message'] ?? 'Unknown error')),
                    'raw_response' => $payload,
                ]);
            }
        } catch (\Throwable $e) {
            $latencyMs = round((microtime(true) - $start) * 1000, 1);

            return response()->json([
                'success' => false,
                'isolated' => true,
                'provider' => $resolved['provider'],
                'latency_ms' => $latencyMs,
                'http_status' => null,
                'message' => 'Network / HTTP Exception: ' . $e->getMessage(),
                'raw_response' => ['exception' => get_class($e), 'error' => $e->getMessage()],
            ]);
        }

        return response()->json([
            'success' => false,
            'isolated' => true,
            'message' => 'Provider tidak dikenali.',
        ], 400);
    }

    /**
     * Send an isolated WhatsApp test STRICTLY to hardcoded 082129711623 (6282129711623).
     * NEVER inserts into `whatsapp_messages`, `bookings`, or any production DB table.
     */
    public function sendWhatsAppTest(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'mode' => 'required|in:ping,custom,booking_created,booking_confirmed,booking_rescheduled,booking_cancelled,booking_completed,qr_media',
            'provider' => 'nullable|in:auto,fonnte,cloud_api',
            'custom_message' => 'nullable|string|max:1500',
            'dry_run' => 'nullable|boolean',
        ]);

        // SERVER-SIDE HARD LOCK: ignore any external target input completely.
        $lockedTarget = self::LOCKED_WA_E164;
        $mode = $validated['mode'];
        $dryRun = (bool) ($validated['dry_run'] ?? false);
        $requestedProvider = $validated['provider'] ?? 'auto';

        $resolved = $this->resolveProviderCredentials($requestedProvider);
        $sandboxPayload = $this->buildIsolatedWhatsAppPayload($mode, $validated['custom_message'] ?? null);

        // Dry-Run mode: return exact preview without calling external API or touching DB.
        if ($dryRun) {
            return response()->json([
                'success' => true,
                'isolated' => true,
                'dry_run' => true,
                'db_writes' => 0,
                'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                'provider' => $resolved['provider'],
                'source' => $resolved['source'],
                'configured' => $resolved['configured'],
                'mode' => $mode,
                'latency_ms' => 0,
                'http_status' => null,
                'message' => 'DRY-RUN selesai (tidak ada pesan dikirim & 0 data disimpan ke database).',
                'request_preview' => [
                    'to' => $lockedTarget,
                    'type' => $sandboxPayload['type'],
                    'message' => $sandboxPayload['message'],
                    'media_url' => $sandboxPayload['media_url'] ?? null,
                ],
                'raw_response' => null,
            ]);
        }

        if (!$resolved['configured']) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'dry_run' => false,
                'db_writes' => 0,
                'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                'provider' => $resolved['provider'],
                'message' => 'Gagal mengirim: kredensial provider "' . $resolved['provider'] . '" belum tersedia di DB maupun .env.',
                'request_preview' => [
                    'to' => $lockedTarget,
                    'type' => $sandboxPayload['type'],
                    'message' => $sandboxPayload['message'],
                ],
            ]);
        }

        $start = microtime(true);

        try {
            if ($resolved['provider'] === 'fonnte') {
                $endpoint = 'https://api.fonnte.com/send';
                $postBody = [
                    'target' => $lockedTarget,
                    'message' => $sandboxPayload['message'],
                ];

                if ($sandboxPayload['type'] === 'image' && !empty($sandboxPayload['media_url'])) {
                    $postBody['url'] = $sandboxPayload['media_url'];
                }

                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $resolved['token']])
                    ->post($endpoint, $postBody);

                $latencyMs = round((microtime(true) - $start) * 1000, 1);
                $rawJson = $response->json() ?? ['raw_body' => $response->body()];
                $ok = $response->successful() && (($rawJson['status'] ?? false) === true);
                $usedFallback = false;

                // Fonnte Lite package has "attachment": false — auto-fallback to plain text + URL
                if (!$ok && !empty($postBody['url'])) {
                    $fallbackMsg = $postBody['message'] . "\n\nTautan QR Code: " . $postBody['url'];
                    $fbRes = Http::withoutVerifying()
                        ->timeout(20)
                        ->withHeaders(['Authorization' => $resolved['token']])
                        ->post($endpoint, [
                            'target' => $lockedTarget,
                            'message' => $fallbackMsg,
                        ]);
                    $latencyMs = round((microtime(true) - $start) * 1000, 1);
                    $fbJson = $fbRes->json() ?? ['raw_body' => $fbRes->body()];
                    if ($fbRes->successful() && (($fbJson['status'] ?? false) === true)) {
                        $ok = true;
                        $usedFallback = true;
                        $rawJson = ['media_attempt' => $rawJson, 'text_fallback' => $fbJson];
                    }
                }

                return response()->json([
                    'success' => $ok,
                    'isolated' => true,
                    'dry_run' => false,
                    'db_writes' => 0,
                    'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                    'provider' => 'fonnte',
                    'source' => $resolved['source'],
                    'endpoint' => $endpoint,
                    'mode' => $mode,
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'fallback_to_text' => $usedFallback,
                    'message' => $ok
                        ? ($usedFallback
                            ? 'Pesan sandbox terkirim ke ' . self::LOCKED_WA_DISPLAY . ' via Fonnte (fallback teks + link QR karena paket Fonnte Lite tidak mendukung lampiran media).'
                            : 'Pesan sandbox terkirim ke ' . self::LOCKED_WA_DISPLAY . ' via Fonnte (0 write ke DB real).')
                        : ('Gagal via Fonnte: ' . ($rawJson['reason'] ?? 'API Error')),
                    'request_preview' => $postBody,
                    'raw_response' => $rawJson,
                ]);
            }

            if ($resolved['provider'] === 'cloud_api') {
                $version = $resolved['version'] ?: 'v20.0';
                $phoneNumberId = $resolved['phone_number_id'];
                $endpoint = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

                if ($sandboxPayload['type'] === 'image' && !empty($sandboxPayload['media_url'])) {
                    $postBody = [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => $lockedTarget,
                        'type' => 'image',
                        'image' => [
                            'link' => $sandboxPayload['media_url'],
                            'caption' => $sandboxPayload['message'],
                        ],
                    ];
                } else {
                    $postBody = [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => $lockedTarget,
                        'type' => 'text',
                        'text' => ['body' => $sandboxPayload['message']],
                    ];
                }

                $response = Http::withoutVerifying()
                    ->timeout(20)
                    ->withToken($resolved['token'])
                    ->post($endpoint, $postBody);

                $latencyMs = round((microtime(true) - $start) * 1000, 1);
                $rawJson = $response->json() ?? ['raw_body' => $response->body()];
                $ok = $response->successful();

                return response()->json([
                    'success' => $ok,
                    'isolated' => true,
                    'dry_run' => false,
                    'db_writes' => 0,
                    'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                    'provider' => 'cloud_api',
                    'source' => $resolved['source'],
                    'endpoint' => $endpoint,
                    'mode' => $mode,
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'message' => $ok
                        ? 'Pesan sandbox terkirim ke ' . self::LOCKED_WA_DISPLAY . ' via Meta Cloud API (0 write ke DB real).'
                        : ('Gagal via Meta Cloud API: ' . ($rawJson['error']['message'] ?? 'API Error')),
                    'request_preview' => $postBody,
                    'raw_response' => $rawJson,
                ]);
            }
        } catch (\Throwable $e) {
            $latencyMs = round((microtime(true) - $start) * 1000, 1);

            return response()->json([
                'success' => false,
                'isolated' => true,
                'dry_run' => false,
                'db_writes' => 0,
                'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                'provider' => $resolved['provider'],
                'latency_ms' => $latencyMs,
                'message' => 'Exception saat kirim WA sandbox: ' . $e->getMessage(),
                'raw_response' => ['exception' => get_class($e), 'error' => $e->getMessage()],
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Provider tidak valid.'], 400);
    }

    /**
     * Send an isolated E-Ticket QR Booking test to WhatsApp (HARD-LOCKED 082129711623) and/or Email.
     * ZERO DB writes (does NOT touch bookings, booking_tickets, customers, whatsapp_messages, email_logs)
     * and ZERO files written to disk (PDF is generated strictly in memory).
     */
    public function sendEticketTest(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'channels' => 'required|in:both,whatsapp,email',
            'to_email' => 'nullable|email|max:255',
            'wa_provider' => 'nullable|in:auto,fonnte,cloud_api',
            'customer_name' => 'nullable|string|max:100',
            'outlet_name' => 'nullable|string|max:120',
            'service_name' => 'nullable|string|max:120',
            'stylist_name' => 'nullable|string|max:100',
            'stylist_phone' => 'nullable|string|max:30',
            'stylist_email' => 'nullable|email|max:255',
            'booking_date' => 'nullable|string|max:30',
            'booking_time' => 'nullable|string|max:20',
            'price' => 'nullable|numeric|min:0',
            'attach_pdf' => 'nullable|boolean',
            'include_stylist_alert' => 'nullable|boolean',
            'dry_run' => 'nullable|boolean',
        ]);

        $channels = $validated['channels'];
        $sendWa = in_array($channels, ['both', 'whatsapp'], true);
        $sendEmail = in_array($channels, ['both', 'email'], true);
        $dryRun = (bool) ($validated['dry_run'] ?? false);
        $attachPdf = (bool) ($validated['attach_pdf'] ?? true);
        $includeStylistAlert = (bool) ($validated['include_stylist_alert'] ?? true);
        $toEmail = $validated['to_email'] ?: auth()->user()->email;

        // Optional custom Capster/Stylist phone & email input for isolated order testing (defaults to locked WA / toEmail)
        $rawStylistPhone = trim((string) ($validated['stylist_phone'] ?? ''));
        $stylistTargetE164 = self::LOCKED_WA_E164;
        $stylistTargetDisplay = self::LOCKED_WA_DISPLAY;
        if ($rawStylistPhone !== '') {
            $digits = preg_replace('/[^0-9]/', '', $rawStylistPhone);
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            if (strlen($digits) >= 9) {
                $stylistTargetE164 = $digits;
                $stylistTargetDisplay = $rawStylistPhone;
            }
        }
        $stylistToEmail = trim((string) ($validated['stylist_email'] ?? '')) ?: $toEmail;

        if ($sendEmail && empty($toEmail)) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'db_writes' => 0,
                'disk_writes' => 0,
                'message' => 'Email tujuan uji coba wajib diisi jika memilih saluran Email.',
            ], 422);
        }

        // Build 100% in-memory dummy E-Ticket data (ZERO DB writes)
        $dummyCode = 'MORE-TEST-' . strtoupper(Str::random(5));
        $dummyPasscode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $customerName = trim((string) (($validated['customer_name'] ?? null) ?: 'IT Sandbox Tester'));
        $outletName = trim((string) (($validated['outlet_name'] ?? null) ?: 'MORE Hair Studio Bandung'));
        $serviceName = trim((string) (($validated['service_name'] ?? null) ?: 'Signature Haircut & Styling'));
        $stylistName = trim((string) (($validated['stylist_name'] ?? null) ?: 'Senior Stylist (Dummy)'));
        $bookingDateRaw = trim((string) (($validated['booking_date'] ?? null) ?: now()->addDay()->format('Y-m-d')));
        try {
            $bookingDateCarbon = \Carbon\Carbon::parse($bookingDateRaw);
        } catch (\Throwable $e) {
            $bookingDateCarbon = now()->addDay();
        }
        $bookingDateFormatted = $bookingDateCarbon->format('d M Y');
        $bookingTime = trim((string) (($validated['booking_time'] ?? null) ?: '14:00'));
        $price = (int) ($validated['price'] ?? 150000);
        $priceFormatted = 'Rp ' . number_format($price, 0, ',', '.');

        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($dummyCode);
        $ticketUrl = url('/booking/ticket/' . $dummyCode);

        $waCaption = "[UJI E-TICKET QR — TERISOLASI]\n\n" .
            "Halo *{$customerName}*,\n" .
            "Berikut adalah E-Ticket & QR Code reservasi (Simulasi IT) kamu di *MORE Hair Studio*:\n\n" .
            "• *Kode Booking*: {$dummyCode}\n" .
            "• *Passcode*: {$dummyPasscode}\n" .
            "• *Studio*: {$outletName}\n" .
            "• *Layanan*: {$serviceName}\n" .
            "• *Hair Artist*: {$stylistName}\n" .
            "• *Tanggal & Jam*: {$bookingDateFormatted} • {$bookingTime} WIB\n" .
            "• *Total*: {$priceFormatted}\n" .
            "• *Tautan Tiket (Dummy)*: {$ticketUrl}\n\n" .
            "Tunjukkan QR Code ini saat check-in di studio.\n" .
            "(Data uji terisolasi — tidak tersimpan ke database produksi.)";

        $emailSubject = "[UJI SANDBOX] E-Ticket & QR Reservasi {$dummyCode} - MORE Hair Studio";
        $emailHtml = "
            <div style='font-family: Arial, sans-serif; padding: 25px; color: #222; max-width: 580px; margin: 0 auto; border: 1px solid #eaeaea; border-radius: 16px; background: #ffffff;'>
                <div style='background: #ecfdf5; border: 1px dashed #10b981; color: #065f46; font-size: 11px; font-weight: bold; text-align: center; padding: 8px 12px; border-radius: 8px; margin-bottom: 18px;'>
                    MODE PENGUJIAN IT TERISOLASI — DATA DUMMY (0 WRITE KE DATABASE)
                </div>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <img src='https://defineyoumore.com/logo/logo.png' alt='MORE Hair Studio' style='height: 38px; margin: 0 auto 8px auto; display: block;' />
                    <p style='color: #888; font-size: 11px; text-transform: uppercase; margin-top: 4px;'>Urban Barbershop &amp; Creative Ecosystem</p>
                </div>

                <p>Halo <strong>" . e($customerName) . "</strong>,</p>
                <p>Ini adalah hasil uji coba pengiriman <strong>E-Ticket &amp; QR Code Reservasi</strong> dari Mode Pengujian IT MORE Hair Studio:</p>

                <div style='text-align: center; margin: 22px 0; padding: 20px; background-color: #fafaf9; border-radius: 12px; border: 1px solid #ebebeb;'>
                    <img src='{$qrUrl}' alt='QR Code {$dummyCode}' style='width: 180px; height: 180px; display: inline-block; margin-bottom: 12px;' />
                    <div style='font-family: monospace; font-size: 18px; font-weight: bold; color: #111; letter-spacing: 1px;'>{$dummyCode}</div>
                    <div style='font-family: monospace; font-size: 12px; color: #0A3D91; margin-top: 4px;'>Passcode: {$dummyPasscode}</div>
                </div>

                <table style='width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px;'>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Studio Lounge:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($outletName) . "</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Layanan:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($serviceName) . "</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Tanggal &amp; Waktu:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$bookingDateFormatted} &bull; " . e($bookingTime) . " WIB</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Hair Artist:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($stylistName) . "</td></tr>
                    <tr><td style='padding: 8px 0; color: #666;'>Total Biaya:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$priceFormatted}</td></tr>
                </table>

                <div style='text-align: center; margin: 22px 0;'>
                    <a href='{$ticketUrl}' style='display: inline-block; padding: 12px 24px; background-color: #c9512d; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 12px; text-transform: uppercase; border-radius: 8px;'>Lihat E-Ticket Digital (Dummy)</a>
                </div>

                <p style='font-size: 11px; color: #999; text-align: center; margin-top: 20px; border-top: 1px solid #f0f0f0; padding-top: 15px;'>Email ini adalah pengujian teknis terisolasi. Tidak ada data reservasi real yang dibuat di database.</p>
            </div>
        ";

        // Generate in-memory PDF bytes (ZERO disk writes) if email + attach_pdf enabled
        $pdfBytes = null;
        $pdfError = null;
        if ($sendEmail && $attachPdf) {
            try {
                $dummyBooking = (object) [
                    'booking_code' => $dummyCode,
                    'status' => 'SANDBOX TEST',
                    'booking_date' => $bookingDateCarbon,
                ];
                $dummyTicket = (object) [
                    'ticket_code' => $dummyCode,
                    'passcode' => $dummyPasscode,
                ];
                $dummyOutlet = (object) [
                    'name' => $outletName,
                    'address' => 'Simulasi IT Sandbox (Data Dummy)',
                ];
                $dummyCustomer = (object) ['name' => $customerName];
                $dummyStylist = (object) ['name' => $stylistName];
                $dummyItems = [
                    (object) [
                        'service' => (object) ['name' => $serviceName],
                        'price' => $price,
                    ],
                ];

                // Embed QR as base64 in PDF if reachable so DomPDF doesn't fail on remote image
                $qrForPdf = $qrUrl;
                $ctx = stream_context_create(['http' => ['timeout' => 5], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
                $qrRaw = @file_get_contents($qrUrl, false, $ctx);
                if ($qrRaw) {
                    $qrForPdf = 'data:image/png;base64,' . base64_encode($qrRaw);
                }

                $pdfHtml = view('emails.ticket_pdf', [
                    'booking' => $dummyBooking,
                    'ticket' => $dummyTicket,
                    'outlet' => $dummyOutlet,
                    'customer' => $dummyCustomer,
                    'stylist' => $dummyStylist,
                    'items' => $dummyItems,
                    'qrCodeUrl' => $qrForPdf,
                ])->render();

                $pdfBytes = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($pdfHtml)->output();
            } catch (\Throwable $e) {
                $pdfError = $e->getMessage();
            }
        }

        $ticketSummary = [
            'booking_code' => $dummyCode,
            'passcode' => $dummyPasscode,
            'customer_name' => $customerName,
            'outlet_name' => $outletName,
            'service_name' => $serviceName,
            'stylist_name' => $stylistName,
            'schedule' => "{$bookingDateFormatted} {$bookingTime} WIB",
            'price' => $priceFormatted,
            'qr_url' => $qrUrl,
            'pdf_generated' => $pdfBytes !== null,
            'pdf_size_kb' => $pdfBytes !== null ? round(strlen($pdfBytes) / 1024, 1) : 0,
            'pdf_error' => $pdfError,
        ];

        $waOutcome = null;
        $emailOutcome = null;
        $stylistWaOutcome = null;
        $stylistEmailOutcome = null;

        $stylistWaText = "[UJI NOTIFIKASI CAPSTER / STYLIST — TERISOLASI]\n\n" .
            "*PEMBERITAHUAN RESERVASI KLIEN BARU*\n\n" .
            "Halo *{$stylistName}*, kamu memiliki jadwal klien baru (Simulasi IT):\n\n" .
            "• *Kode Booking*: {$dummyCode}\n" .
            "• *Nama Klien*: {$customerName}\n" .
            "• *No. HP Klien*: " . self::LOCKED_WA_DISPLAY . "\n" .
            "• *Cabang Studio*: {$outletName}\n" .
            "• *Layanan*: {$serviceName}\n" .
            "• *Tanggal*: {$bookingDateFormatted}\n" .
            "• *Jam Sesi*: {$bookingTime} WIB\n\n" .
            "Mohon periksa jadwal kamu dan persiapkan pelayanan terbaik.\n" .
            "(Data uji terisolasi — 0 write ke database.)";

        $stylistEmailSubject = "[UJI SANDBOX CAPSTER] Klien Baru {$customerName} — {$bookingDateFormatted} {$bookingTime} WIB ({$dummyCode})";
        $stylistEmailHtml = "
            <div style='font-family: Arial, sans-serif; padding: 25px; color: #222; max-width: 580px; margin: 0 auto; border: 1px solid #eaeaea; border-radius: 16px; background: #ffffff;'>
                <div style='background: #eff6ff; border: 1px dashed #0A3D91; color: #0A3D91; font-size: 11px; font-weight: bold; text-align: center; padding: 8px 12px; border-radius: 8px; margin-bottom: 18px;'>
                    MODE PENGUJIAN IT — SIMULASI PEMBERITAHUAN CAPSTER / HAIR STYLIST (0 WRITE KE DB)
                </div>
                <div style='text-align: center; margin-bottom: 18px;'>
                    <img src='https://defineyoumore.com/logo/logo.png' alt='MORE Hair Studio' style='height: 36px; margin: 0 auto 8px auto; display: block;' />
                    <p style='color: #0A3D91; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-top: 4px;'>Notifikasi Jadwal Hair Artist / Capster</p>
                </div>
                <p>Halo <strong>" . e($stylistName) . "</strong>,</p>
                <p>Kamu mendapatkan jadwal klien baru di <strong>" . e($outletName) . "</strong> pada <strong>{$bookingDateFormatted} pukul " . e($bookingTime) . " WIB</strong>:</p>
                <table style='width: 100%; border-collapse: collapse; margin: 18px 0; font-size: 13px;'>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Kode Booking:</td><td style='padding: 8px 0; font-weight: bold; text-align: right; font-family: monospace;'>{$dummyCode}</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Nama Klien:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($customerName) . "</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>No. HP Klien:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . self::LOCKED_WA_DISPLAY . "</td></tr>
                    <tr style='border-bottom: 1px solid #f0f0f0;'><td style='padding: 8px 0; color: #666;'>Layanan:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>" . e($serviceName) . "</td></tr>
                    <tr><td style='padding: 8px 0; color: #666;'>Tanggal &amp; Jam Sesi:</td><td style='padding: 8px 0; font-weight: bold; text-align: right;'>{$bookingDateFormatted} &bull; " . e($bookingTime) . " WIB</td></tr>
                </table>
                <p style='font-size: 11px; color: #999; text-align: center; margin-top: 18px; border-top: 1px solid #f0f0f0; padding-top: 14px;'>Email simulasi pengujian terisolasi (0 write ke database).</p>
            </div>
        ";

        // 1. WhatsApp Delivery (HARD-LOCKED to 082129711623 / 6282129711623, ZERO DB WRITES)
        if ($sendWa) {
            $lockedTarget = self::LOCKED_WA_E164;
            $resolved = $this->resolveProviderCredentials($validated['wa_provider'] ?? 'auto');

            if ($dryRun) {
                $waOutcome = [
                    'success' => true,
                    'dry_run' => true,
                    'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                    'provider' => $resolved['provider'],
                    'configured' => $resolved['configured'],
                    'http_status' => null,
                    'latency_ms' => 0,
                    'message' => 'Dry-Run WhatsApp E-Ticket QR siap (tidak dikirim).',
                    'payload_preview' => [
                        'to' => $lockedTarget,
                        'media_url' => $qrUrl,
                        'caption' => $waCaption,
                    ],
                ];
            } elseif (!$resolved['configured']) {
                $waOutcome = [
                    'success' => false,
                    'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                    'provider' => $resolved['provider'],
                    'latency_ms' => 0,
                    'message' => 'Kredensial WhatsApp belum dikonfigurasi.',
                ];
            } else {
                $start = microtime(true);
                try {
                    if ($resolved['provider'] === 'fonnte') {
                        $endpoint = 'https://api.fonnte.com/send';
                        $response = Http::withoutVerifying()
                            ->timeout(20)
                            ->withHeaders(['Authorization' => $resolved['token']])
                            ->post($endpoint, [
                                'target' => $lockedTarget,
                                'url' => $qrUrl,
                                'message' => $waCaption,
                            ]);
                        $latencyMs = round((microtime(true) - $start) * 1000, 1);
                        $rawJson = $response->json() ?? ['raw_body' => $response->body()];
                        $ok = $response->successful() && (($rawJson['status'] ?? false) === true);
                        $usedFallback = false;

                        if (!$ok) {
                            $fbRes = Http::withoutVerifying()
                                ->timeout(20)
                                ->withHeaders(['Authorization' => $resolved['token']])
                                ->post($endpoint, [
                                    'target' => $lockedTarget,
                                    'message' => $waCaption . "\n\nQR Code E-Ticket: {$qrUrl}",
                                ]);
                            $latencyMs = round((microtime(true) - $start) * 1000, 1);
                            $fbJson = $fbRes->json() ?? ['raw_body' => $fbRes->body()];
                            if ($fbRes->successful() && (($fbJson['status'] ?? false) === true)) {
                                $ok = true;
                                $usedFallback = true;
                                $rawJson = ['media_attempt' => $rawJson, 'text_fallback' => $fbJson];
                            }
                        }

                        $waOutcome = [
                            'success' => $ok,
                            'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                            'provider' => 'fonnte',
                            'http_status' => $response->status(),
                            'latency_ms' => $latencyMs,
                            'fallback_to_text' => $usedFallback,
                            'message' => $ok
                                ? ($usedFallback
                                    ? 'E-Ticket QR terkirim ke WhatsApp ' . self::LOCKED_WA_DISPLAY . ' via Fonnte (fallback teks + link QR; paket Fonnte Lite tidak mendukung lampiran media).'
                                    : 'E-Ticket QR terkirim ke WhatsApp ' . self::LOCKED_WA_DISPLAY . ' via Fonnte.')
                                : ('Gagal via Fonnte: ' . ($rawJson['reason'] ?? 'API Error')),
                            'raw_response' => $rawJson,
                        ];
                    } else {
                        $version = $resolved['version'] ?: 'v20.0';
                        $endpoint = "https://graph.facebook.com/{$version}/{$resolved['phone_number_id']}/messages";
                        $response = Http::withoutVerifying()
                            ->timeout(20)
                            ->withToken($resolved['token'])
                            ->post($endpoint, [
                                'messaging_product' => 'whatsapp',
                                'recipient_type' => 'individual',
                                'to' => $lockedTarget,
                                'type' => 'image',
                                'image' => [
                                    'link' => $qrUrl,
                                    'caption' => $waCaption,
                                ],
                            ]);
                        $latencyMs = round((microtime(true) - $start) * 1000, 1);
                        $rawJson = $response->json() ?? ['raw_body' => $response->body()];
                        $ok = $response->successful();

                        $waOutcome = [
                            'success' => $ok,
                            'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                            'provider' => 'cloud_api',
                            'http_status' => $response->status(),
                            'latency_ms' => $latencyMs,
                            'message' => $ok
                                ? 'E-Ticket QR terkirim ke WhatsApp ' . self::LOCKED_WA_DISPLAY . ' via Meta Cloud API.'
                                : ('Gagal via Cloud API: ' . ($rawJson['error']['message'] ?? 'API Error')),
                            'raw_response' => $rawJson,
                        ];
                    }
                } catch (\Throwable $e) {
                    $waOutcome = [
                        'success' => false,
                        'target_locked' => self::LOCKED_WA_DISPLAY . ' (' . $lockedTarget . ')',
                        'provider' => $resolved['provider'],
                        'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                        'message' => 'Exception WhatsApp: ' . $e->getMessage(),
                    ];
                }
            }
        }

        // 2. Email Delivery (Isolated Symfony SMTP + In-Memory PDF, ZERO DB WRITES & ZERO DISK WRITES)
        if ($sendEmail) {
            $smtp = $this->resolveSmtpCredentials();
            if ($dryRun) {
                $emailOutcome = [
                    'success' => true,
                    'dry_run' => true,
                    'to_email' => $toEmail,
                    'subject' => $emailSubject,
                    'smtp_host' => $smtp['host'] ? ($smtp['host'] . ':' . $smtp['port']) : 'Belum dikonfigurasi',
                    'pdf_attached' => $pdfBytes !== null,
                    'pdf_size_kb' => $pdfBytes !== null ? round(strlen($pdfBytes) / 1024, 1) : 0,
                    'latency_ms' => 0,
                    'message' => 'Dry-Run Email E-Ticket QR siap (tidak dikirim).',
                ];
            } elseif (empty($smtp['host']) || empty($smtp['port'])) {
                $emailOutcome = [
                    'success' => false,
                    'to_email' => $toEmail,
                    'latency_ms' => 0,
                    'message' => 'Konfigurasi SMTP host/port belum lengkap.',
                ];
            } else {
                $start = microtime(true);
                try {
                    $tls = strtolower((string) $smtp['encryption']) === 'ssl' || (int) $smtp['port'] === 465;
                    $transport = new EsmtpTransport($smtp['host'], (int) $smtp['port'], $tls);
                    if (!empty($smtp['username'])) {
                        $transport->setUsername($smtp['username']);
                    }
                    if (!empty($smtp['password'])) {
                        $transport->setPassword($smtp['password']);
                    }

                    $mailer = new SymfonyMailer($transport);
                    $fromEmail = $smtp['fromAddress'] ?: ('noreply@' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'morehairstudio.com'));
                    $fromName = $smtp['fromName'] ?: 'MORE Hair Studio';

                    $email = (new SymfonyEmail())
                        ->from(new SymfonyAddress($fromEmail, $fromName))
                        ->to($toEmail)
                        ->subject($emailSubject)
                        ->html($emailHtml)
                        ->text(strip_tags($waCaption));

                    if ($pdfBytes !== null) {
                        $email->attach($pdfBytes, "Ticket-{$dummyCode}.pdf", 'application/pdf');
                    }

                    $mailer->send($email);
                    $latencyMs = round((microtime(true) - $start) * 1000, 1);

                    $emailOutcome = [
                        'success' => true,
                        'to_email' => $toEmail,
                        'subject' => $emailSubject,
                        'smtp_host' => $smtp['host'] . ':' . $smtp['port'],
                        'pdf_attached' => $pdfBytes !== null,
                        'pdf_size_kb' => $pdfBytes !== null ? round(strlen($pdfBytes) / 1024, 1) : 0,
                        'latency_ms' => $latencyMs,
                        'message' => "E-Ticket QR terkirim ke {$toEmail}" . ($pdfBytes !== null ? " (+ lampiran PDF {$ticketSummary['pdf_size_kb']} KB)." : '.'),
                    ];
                } catch (\Throwable $e) {
                    $emailOutcome = [
                        'success' => false,
                        'to_email' => $toEmail,
                        'smtp_host' => $smtp['host'] . ':' . $smtp['port'],
                        'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                        'message' => 'SMTP Error: ' . $e->getMessage(),
                    ];
                }
            }
        }

        // 3. Optional Capster / Hair Stylist Alert Simulation (Custom Capster WA/Email input or fallback to locked test target, 0 DB Writes)
        if ($includeStylistAlert && $sendWa) {
            $resolved = $this->resolveProviderCredentials($validated['wa_provider'] ?? 'auto');
            if ($dryRun) {
                $stylistWaOutcome = [
                    'success' => true,
                    'dry_run' => true,
                    'target' => $stylistTargetDisplay . ' (' . $stylistTargetE164 . ')',
                    'provider' => $resolved['provider'],
                    'latency_ms' => 0,
                    'message' => 'Dry-Run WA Pemberitahuan Capster/Stylist siap ke ' . $stylistTargetDisplay . '.',
                ];
            } elseif ($resolved['configured']) {
                $start = microtime(true);
                try {
                    if ($resolved['provider'] === 'fonnte') {
                        $res = Http::withoutVerifying()->timeout(20)
                            ->withHeaders(['Authorization' => $resolved['token']])
                            ->post('https://api.fonnte.com/send', [
                                'target' => $stylistTargetE164,
                                'message' => $stylistWaText,
                            ]);
                        $raw = $res->json() ?? [];
                        $ok = $res->successful() && (($raw['status'] ?? false) === true);
                        $stylistWaOutcome = [
                            'success' => $ok,
                            'target' => $stylistTargetDisplay . ' (' . $stylistTargetE164 . ')',
                            'provider' => 'fonnte',
                            'http_status' => $res->status(),
                            'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                            'message' => $ok ? 'Notifikasi WA Capster/Stylist terkirim ke ' . $stylistTargetDisplay . '.' : ('Gagal WA Capster: ' . ($raw['reason'] ?? 'API Error')),
                        ];
                    } else {
                        $ver = $resolved['version'] ?: 'v20.0';
                        $res = Http::withoutVerifying()->timeout(20)
                            ->withToken($resolved['token'])
                            ->post("https://graph.facebook.com/{$ver}/{$resolved['phone_number_id']}/messages", [
                                'messaging_product' => 'whatsapp',
                                'recipient_type' => 'individual',
                                'to' => $stylistTargetE164,
                                'type' => 'text',
                                'text' => ['body' => $stylistWaText],
                            ]);
                        $ok = $res->successful();
                        $stylistWaOutcome = [
                            'success' => $ok,
                            'target' => $stylistTargetDisplay . ' (' . $stylistTargetE164 . ')',
                            'provider' => 'cloud_api',
                            'http_status' => $res->status(),
                            'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                            'message' => $ok ? 'Notifikasi WA Capster/Stylist terkirim ke ' . $stylistTargetDisplay . '.' : 'Gagal WA Capster via Cloud API.',
                        ];
                    }
                } catch (\Throwable $e) {
                    $stylistWaOutcome = ['success' => false, 'target' => $stylistTargetDisplay, 'latency_ms' => round((microtime(true) - $start) * 1000, 1), 'message' => $e->getMessage()];
                }
            }
        }

        if ($includeStylistAlert && $sendEmail) {
            $smtp = $this->resolveSmtpCredentials();
            if ($dryRun) {
                $stylistEmailOutcome = [
                    'success' => true,
                    'dry_run' => true,
                    'to_email' => $stylistToEmail,
                    'latency_ms' => 0,
                    'message' => "Dry-Run Email Pemberitahuan Capster/Stylist siap ke {$stylistToEmail}.",
                ];
            } elseif (!empty($smtp['host']) && !empty($smtp['port'])) {
                $start = microtime(true);
                try {
                    $tls = strtolower((string) $smtp['encryption']) === 'ssl' || (int) $smtp['port'] === 465;
                    $transport = new EsmtpTransport($smtp['host'], (int) $smtp['port'], $tls);
                    if (!empty($smtp['username'])) $transport->setUsername($smtp['username']);
                    if (!empty($smtp['password'])) $transport->setPassword($smtp['password']);
                    $mailer = new SymfonyMailer($transport);
                    $fromEmail = $smtp['fromAddress'] ?: ('noreply@' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'morehairstudio.com'));
                    $fromName = $smtp['fromName'] ?: 'MORE Hair Studio';

                    $mail = (new SymfonyEmail())
                        ->from(new SymfonyAddress($fromEmail, $fromName))
                        ->to($stylistToEmail)
                        ->subject($stylistEmailSubject)
                        ->html($stylistEmailHtml)
                        ->text(strip_tags($stylistWaText));

                    $mailer->send($mail);
                    $stylistEmailOutcome = [
                        'success' => true,
                        'to_email' => $stylistToEmail,
                        'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                        'message' => "Notifikasi Email Capster/Stylist terkirim ke {$stylistToEmail}.",
                    ];
                } catch (\Throwable $e) {
                    $stylistEmailOutcome = ['success' => false, 'to_email' => $stylistToEmail, 'latency_ms' => round((microtime(true) - $start) * 1000, 1), 'message' => 'SMTP Error: ' . $e->getMessage()];
                }
            }
        }

        $overallOk = (!$sendWa || ($waOutcome['success'] ?? false))
            && (!$sendEmail || ($emailOutcome['success'] ?? false))
            && (!$includeStylistAlert || !$sendWa || ($stylistWaOutcome['success'] ?? false))
            && (!$includeStylistAlert || !$sendEmail || ($stylistEmailOutcome['success'] ?? false));

        return response()->json([
            'success' => $overallOk,
            'isolated' => true,
            'dry_run' => $dryRun,
            'db_writes' => 0,
            'disk_writes' => 0,
            'channels' => $channels,
            'ticket_preview' => $ticketSummary,
            'whatsapp' => $waOutcome,
            'email' => $emailOutcome,
            'stylist_whatsapp' => $stylistWaOutcome,
            'stylist_email' => $stylistEmailOutcome,
            'message' => $dryRun
                ? 'Simulasi (Dry-Run) E-Ticket QR & Notifikasi Capster selesai — 0 pesan dikirim, 0 data ke DB.'
                : ($overallOk
                    ? 'Pengujian E-Ticket QR & Pemberitahuan Capster/Stylist selesai berhasil (0 data ke database & 0 file ke disk).'
                    : 'Pengujian selesai dengan sebagian/seluruh saluran gagal — cek detail di bawah.'),
        ]);
    }

    /**
     * Run system health probes (DB, Cache, Queue, Storage, Integrations) & update SLA snapshot.
     */
    public function probeSystem(Request $request)
    {
        $this->ensureSuperAdmin();

        $persist = $request->boolean('record_sla', true);
        $snapshot = \App\Services\SystemHealthService::capture($persist);
        $slaSummary = \App\Services\SystemHealthService::getSlaSummary();

        return response()->json([
            'success' => true,
            'isolated' => true,
            'checked_at' => now()->toDateTimeString(),
            'snapshot' => $snapshot,
            'sla' => $slaSummary,
        ]);
    }

    /**
     * Trigger immediate database backup from IT Console & return updated auto-backup status.
     */
    public function runBackupNow(Request $request)
    {
        $this->ensureSuperAdmin();

        $compress = $request->boolean('compress', true);
        $service = app(\App\Services\DatabaseBackupService::class);
        $result = $service->createBackup($compress, 'it_console_manual');

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? 'Backup selesai diproses.',
            'backup' => $result,
            'summary' => $this->collectBackupSummary(),
        ]);
    }

    /**
     * Send comprehensive Daily IT & Operations Report email immediately (defaults to trygaming303@gmail.com).
     */
    public function sendDailyReportNow(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'to_email' => 'nullable|email|max:255',
        ]);

        $res = \App\Services\ItReportAndAlertService::sendDailyReport($validated['to_email'] ?? null);

        return response()->json([
            'success' => (bool) ($res['success'] ?? false),
            'to' => $res['to'] ?? \App\Services\ItReportAndAlertService::getRecipientEmail(),
            'latency_ms' => $res['latency_ms'] ?? 0,
            'message' => $res['message'] ?? 'Laporan harian selesai diproses.',
        ]);
    }

    /**
     * Send an isolated test Incident Alert email immediately (0 DB writes, bypasses 15m cooldown).
     */
    public function sendIncidentTestNow(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'to_email' => 'nullable|email|max:255',
        ]);

        $res = \App\Services\ItReportAndAlertService::sendIncidentAlert(
            'it_console_incident_test',
            'high',
            'Simulasi Uji Alert Insiden Real-Time dari Dashboard IT',
            [
                'Dipicu Oleh' => auth()->user()->email,
                'Status Uji' => 'SIMULASI TERISOLASI (0 DB WRITES)',
                'Cakupan Alert Otomatis' => 'SLA Down/Degraded, Serangan Keamanan High/Critical, Gagal Gateway WhatsApp, Gagal Backup DB, Server Error 500',
            ],
            'manual_test_' . time(),
            true,
            $validated['to_email'] ?? null
        );

        return response()->json([
            'success' => (bool) ($res['success'] ?? false),
            'to' => $res['to'] ?? \App\Services\ItReportAndAlertService::getRecipientEmail(),
            'latency_ms' => $res['latency_ms'] ?? 0,
            'message' => $res['message'] ?? 'Uji alert insiden selesai diproses.',
        ]);
    }

    /**
     * Fetch Security & Attack Events log (`security_events`) with filters.
     */
    public function securityEvents(Request $request)
    {
        $this->ensureSuperAdmin();

        if (!\Illuminate\Support\Facades\Schema::hasTable('security_events')) {
            return response()->json([
                'success' => true,
                'table_ready' => false,
                'summary' => $this->collectSecuritySummary(),
                'events' => [],
            ]);
        }

        $query = DB::table('security_events')->orderByDesc('id');

        if ($severity = $request->query('severity')) {
            if (in_array($severity, ['low', 'medium', 'high', 'critical'], true)) {
                $query->where('severity', $severity);
            }
        }
        if ($type = $request->query('event_type')) {
            $query->where('event_type', $type);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('url', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%")
                  ->orWhere('event_type', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 5), 50);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'table_ready' => true,
            'summary' => $this->collectSecuritySummary(),
            'events' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Fetch System Activity Audit Logs (`audit_logs`) with user details & search filter.
     */
    public function activityLogs(Request $request)
    {
        $this->ensureSuperAdmin();

        if (!\Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
            return response()->json([
                'success' => true,
                'table_ready' => false,
                'summary' => $this->collectActivitySummary(),
                'logs' => [],
            ]);
        }

        $query = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select(
                'audit_logs.id',
                'audit_logs.user_id',
                'users.name as user_name',
                'users.email as user_email',
                'users.role as user_role',
                'audit_logs.action',
                'audit_logs.model_type',
                'audit_logs.ip_address',
                'audit_logs.new_values',
                'audit_logs.created_at'
            )
            ->orderByDesc('audit_logs.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('audit_logs.action', 'like', "%{$search}%")
                  ->orWhere('audit_logs.ip_address', 'like', "%{$search}%")
                  ->orWhere('users.name', 'like', "%{$search}%")
                  ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 5), 50);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'table_ready' => true,
            'summary' => $this->collectActivitySummary(),
            'logs' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Fetch Real Customer Behavioral Patterns, Location & Consent Telemetry (`visit_logs` + `customer_telemetry_events`).
     */
    public function telemetryData(Request $request)
    {
        $this->ensureSuperAdmin();

        $search = trim((string) $request->query('search', ''));
        $since24h = now()->subHours(24);
        $since7d = now()->subDays(7);

        $summary = [
            'visits_24h' => 0,
            'unique_visitors_24h' => 0,
            'consent_accepted_24h' => 0,
            'consent_rate_pct' => 0,
            'events_24h' => 0,
            'avg_duration_sec' => 0,
        ];
        $patterns = [
            'top_locations' => [],
            'top_pages' => [],
            'top_sources' => [],
            'top_devices' => [],
            'top_ctas' => [],
        ];
        $recentVisits = [];
        $recentEvents = [];
        $visitsPagination = ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0];
        $eventsPagination = ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0];
        $perPage = min(max((int) $request->query('per_page', 15), 5), 50);

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('visit_logs')) {
                $summary['visits_24h'] = DB::table('visit_logs')->where('created_at', '>=', $since24h)->count();
                $summary['unique_visitors_24h'] = DB::table('visit_logs')
                    ->where('created_at', '>=', $since24h)
                    ->whereNotNull('visitor_id')
                    ->distinct('visitor_id')
                    ->count('visitor_id');
                $summary['consent_accepted_24h'] = DB::table('visit_logs')
                    ->where('created_at', '>=', $since24h)
                    ->where('consent_status', 'accepted')
                    ->count();
                $summary['consent_rate_pct'] = $summary['visits_24h'] > 0
                    ? round(($summary['consent_accepted_24h'] / $summary['visits_24h']) * 100, 1)
                    : 0;

                $patterns['top_locations'] = DB::table('visit_logs')
                    ->select('location', DB::raw('COUNT(*) as total'))
                    ->where('created_at', '>=', $since7d)
                    ->whereNotNull('location')
                    ->groupBy('location')
                    ->orderByDesc('total')
                    ->limit(8)
                    ->get();

                $patterns['top_pages'] = DB::table('visit_logs')
                    ->select('page_url', DB::raw('COUNT(*) as total'))
                    ->where('created_at', '>=', $since7d)
                    ->groupBy('page_url')
                    ->orderByDesc('total')
                    ->limit(8)
                    ->get();

                $patterns['top_sources'] = DB::table('visit_logs')
                    ->select('source_channel', DB::raw('COUNT(*) as total'))
                    ->where('created_at', '>=', $since7d)
                    ->whereNotNull('source_channel')
                    ->groupBy('source_channel')
                    ->orderByDesc('total')
                    ->limit(8)
                    ->get();

                $patterns['top_devices'] = DB::table('visit_logs')
                    ->select(DB::raw("CONCAT(COALESCE(device,'Unknown'), ' / ', COALESCE(os,'Unknown')) as label"), DB::raw('COUNT(*) as total'))
                    ->where('created_at', '>=', $since7d)
                    ->groupBy('label')
                    ->orderByDesc('total')
                    ->limit(8)
                    ->get();

                $vQuery = DB::table('visit_logs')->orderByDesc('id');
                if ($search !== '') {
                    $vQuery->where(function ($q) use ($search) {
                        $q->where('ip_address', 'like', "%{$search}%")
                          ->orWhere('visitor_id', 'like', "%{$search}%")
                          ->orWhere('location', 'like', "%{$search}%")
                          ->orWhere('page_url', 'like', "%{$search}%")
                          ->orWhere('source_channel', 'like', "%{$search}%");
                    });
                }
                $vPaginator = $vQuery->paginate($perPage, ['*'], 'visits_page');
                $recentVisits = $vPaginator->items();
                $visitsPagination = [
                    'current_page' => $vPaginator->currentPage(),
                    'last_page' => $vPaginator->lastPage(),
                    'per_page' => $vPaginator->perPage(),
                    'total' => $vPaginator->total(),
                ];
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('customer_telemetry_events')) {
                $summary['events_24h'] = DB::table('customer_telemetry_events')
                    ->where('created_at', '>=', $since24h)
                    ->count();
                $avgDur = DB::table('customer_telemetry_events')
                    ->where('created_at', '>=', $since7d)
                    ->where('event_name', 'page_exit')
                    ->whereNotNull('duration_seconds')
                    ->avg('duration_seconds');
                $summary['avg_duration_sec'] = $avgDur ? round((float) $avgDur, 1) : 0;

                $patterns['top_ctas'] = DB::table('customer_telemetry_events')
                    ->select('element_label', 'event_name', DB::raw('COUNT(*) as total'))
                    ->where('created_at', '>=', $since7d)
                    ->whereIn('event_name', ['click_cta', 'outbound_click'])
                    ->whereNotNull('element_label')
                    ->groupBy('element_label', 'event_name')
                    ->orderByDesc('total')
                    ->limit(8)
                    ->get();

                $eQuery = DB::table('customer_telemetry_events')->orderByDesc('id');
                if ($search !== '') {
                    $eQuery->where(function ($q) use ($search) {
                        $q->where('ip_address', 'like', "%{$search}%")
                          ->orWhere('visitor_id', 'like', "%{$search}%")
                          ->orWhere('location', 'like', "%{$search}%")
                          ->orWhere('page_url', 'like', "%{$search}%")
                          ->orWhere('element_label', 'like', "%{$search}%")
                          ->orWhere('event_name', 'like', "%{$search}%");
                    });
                }
                $ePaginator = $eQuery->paginate($perPage, ['*'], 'events_page');
                $recentEvents = $ePaginator->items();
                $eventsPagination = [
                    'current_page' => $ePaginator->currentPage(),
                    'last_page' => $ePaginator->lastPage(),
                    'per_page' => $ePaginator->perPage(),
                    'total' => $ePaginator->total(),
                ];
            }
        } catch (\Throwable $e) {
            // Fail-safe
        }

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'patterns' => $patterns,
            'recent_visits' => $recentVisits,
            'recent_events' => $recentEvents,
            'visits_pagination' => $visitsPagination,
            'events_pagination' => $eventsPagination,
        ]);
    }

    /**
     * Test SMTP TCP socket connectivity (READ-ONLY, sends no email, writes no DB).
     */
    public function probeSmtp()
    {
        $this->ensureSuperAdmin();

        $smtp = $this->resolveSmtpCredentials();
        if (empty($smtp['host']) || empty($smtp['port'])) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'message' => 'Konfigurasi SMTP host/port belum diisi.',
            ]);
        }

        $start = microtime(true);
        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($smtp['host'], (int) $smtp['port'], $errno, $errstr, 8);
        $latencyMs = round((microtime(true) - $start) * 1000, 1);

        if (!$socket) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'host' => $smtp['host'],
                'port' => $smtp['port'],
                'latency_ms' => $latencyMs,
                'message' => "TCP Socket gagal ke {$smtp['host']}:{$smtp['port']} ({$errno}: {$errstr})",
            ]);
        }

        stream_set_timeout($socket, 5);
        $banner = trim((string) @fgets($socket, 512));
        fclose($socket);

        return response()->json([
            'success' => true,
            'isolated' => true,
            'host' => $smtp['host'],
            'port' => $smtp['port'],
            'encryption' => $smtp['encryption'],
            'latency_ms' => $latencyMs,
            'banner' => $banner,
            'message' => "TCP Socket terhubung ke {$smtp['host']}:{$smtp['port']} ({$latencyMs} ms).",
        ]);
    }

    /**
     * Send isolated test email via temporary Symfony SMTP transport (ZERO writes to `email_logs`).
     */
    public function sendSmtpTest(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'to_email' => 'required|email|max:255',
            'subject' => 'nullable|string|max:160',
        ]);

        $smtp = $this->resolveSmtpCredentials();
        if (empty($smtp['host']) || empty($smtp['port'])) {
            return response()->json([
                'success' => false,
                'isolated' => true,
                'db_writes' => 0,
                'message' => 'Konfigurasi SMTP belum lengkap.',
            ]);
        }

        $start = microtime(true);
        try {
            $tls = strtolower((string) $smtp['encryption']) === 'ssl' || (int) $smtp['port'] === 465;
            $transport = new EsmtpTransport($smtp['host'], (int) $smtp['port'], $tls);

            if (!empty($smtp['username'])) {
                $transport->setUsername($smtp['username']);
            }
            if (!empty($smtp['password'])) {
                $transport->setPassword($smtp['password']);
            }

            $mailer = new SymfonyMailer($transport);
            $subject = $validated['subject'] ?: '[IT SANDBOX] MORE Hair Studio SMTP Diagnostics';
            $fromEmail = $smtp['fromAddress'] ?: ('noreply@' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'morehairstudio.com'));
            $fromName = $smtp['fromName'] ?: 'MORE Hair Studio IT Sandbox';

            $email = (new SymfonyEmail())
                ->from(new SymfonyAddress($fromEmail, $fromName))
                ->to($validated['to_email'])
                ->subject($subject)
                ->text(
                    "MORE Hair Studio — Hidden IT Console SMTP Sandbox Test\n\n" .
                    "Timestamp : " . now()->format('Y-m-d H:i:s T') . "\n" .
                    "Host      : {$smtp['host']}:{$smtp['port']} ({$smtp['encryption']})\n" .
                    "Triggered : " . auth()->user()->email . "\n" .
                    "Isolation : ZERO DB WRITES (tidak dicatat di email_logs).\n"
                );

            $mailer->send($email);
            $latencyMs = round((microtime(true) - $start) * 1000, 1);

            return response()->json([
                'success' => true,
                'isolated' => true,
                'db_writes' => 0,
                'latency_ms' => $latencyMs,
                'message' => "Email sandbox terkirim ke {$validated['to_email']} ({$latencyMs} ms, 0 write ke DB).",
            ]);
        } catch (\Throwable $e) {
            $latencyMs = round((microtime(true) - $start) * 1000, 1);

            return response()->json([
                'success' => false,
                'isolated' => true,
                'db_writes' => 0,
                'latency_ms' => $latencyMs,
                'message' => 'SMTP Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Read-only tail of storage/logs/laravel.log.
     */
    public function readLogs(Request $request)
    {
        $this->ensureSuperAdmin();

        $limit = min(max((int) $request->query('lines', 120), 20), 300);
        $level = strtoupper((string) $request->query('level', 'ALL'));
        $logPath = storage_path('logs/laravel.log');

        if (!file_exists($logPath)) {
            return response()->json([
                'success' => true,
                'exists' => false,
                'size_kb' => 0,
                'lines' => [],
            ]);
        }

        // Efficient tail read (max last 256 KB to keep memory bounded)
        $size = filesize($logPath);
        $chunkSize = min($size, 262144);
        $fp = fopen($logPath, 'rb');
        fseek($fp, max(0, $size - $chunkSize));
        $content = fread($fp, $chunkSize) ?: '';
        fclose($fp);

        $rawLines = preg_split("/\r\n|\n|\r/", trim($content)) ?: [];

        if (in_array($level, ['ERROR', 'WARNING', 'INFO', 'CRITICAL'], true)) {
            $rawLines = array_values(array_filter($rawLines, function ($line) use ($level) {
                return stripos($line, '.' . $level) !== false || stripos($line, $level . ':') !== false;
            }));
        }

        $tail = array_slice($rawLines, -$limit);

        return response()->json([
            'success' => true,
            'exists' => true,
            'size_kb' => round($size / 1024, 1),
            'total_returned' => count($tail),
            'lines' => $tail,
        ]);
    }

    /**
     * Build realistic isolated sandbox payloads (uses 100% dummy booking data).
     */
    protected function buildIsolatedWhatsAppPayload(string $mode, ?string $customMessage): array
    {
        $ts = now()->format('d M Y H:i:s') . ' WIB';
        $dummyCode = 'MORE-TEST-' . strtoupper(Str::random(4));
        $dummyDate = now()->addDay()->format('d F Y');
        $dummyQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($dummyCode);

        return match ($mode) {
            'ping' => [
                'type' => 'text',
                'message' => "[IT SANDBOX PING] MORE Hair Studio\n\n" .
                    "Status: Koneksi WhatsApp Gateway OK.\n" .
                    "Target Locked: " . self::LOCKED_WA_DISPLAY . "\n" .
                    "Env: " . config('app.env') . "\n" .
                    "Waktu Server: {$ts}\n\n" .
                    "(Pesan uji terisolasi — tidak tercatat di data transaksi/log real.)",
            ],
            'custom' => [
                'type' => 'text',
                'message' => "[IT SANDBOX TEST]\n" . trim((string) ($customMessage ?: 'Test pesan kustom dari Hidden IT Console.')),
            ],
            'booking_created' => [
                'type' => 'text',
                'message' => "[IT SANDBOX — SIMULASI BOOKING CREATED]\n\n" .
                    "Halo IT Tester (Dummy),\n\nBooking kamu di *MORE Hair Studio* telah dibuat!\n\n" .
                    "• *Kode Booking*: {$dummyCode}\n" .
                    "• *Layanan*: Signature Haircut & Styling (Sandbox)\n" .
                    "• *Tanggal*: {$dummyDate}\n" .
                    "• *Jam*: 14:00 WIB\n" .
                    "• *Tiket Digital (Dummy)*: " . url('/booking/ticket/' . $dummyCode) . "\n\n" .
                    "Ini adalah simulasi IT terisolasi (data fiktif, tidak masuk database).",
            ],
            'booking_confirmed' => [
                'type' => 'text',
                'message' => "[IT SANDBOX — SIMULASI BOOKING CONFIRMED]\n\n" .
                    "Halo IT Tester (Dummy),\n\nReservasi *{$dummyCode}* kamu pada {$dummyDate} pukul 14:00 WIB telah *DIKONFIRMASI* oleh tim *MORE Hair Studio*.\n\n" .
                    "Mohon hadir tepat waktu sesuai jadwal sesi. (Pesan simulasi terisolasi)",
            ],
            'booking_rescheduled' => [
                'type' => 'text',
                'message' => "[IT SANDBOX — SIMULASI BOOKING RESCHEDULED]\n\n" .
                    "Halo IT Tester (Dummy),\n\nJadwal reservasi *{$dummyCode}* berhasil dijadwalkan ulang ke:\n" .
                    "• *Tanggal Baru*: {$dummyDate}\n" .
                    "• *Jam Baru*: 16:30 WIB\n\n" .
                    "(Pesan simulasi terisolasi — 0 perubahan data real)",
            ],
            'booking_cancelled' => [
                'type' => 'text',
                'message' => "[IT SANDBOX — SIMULASI BOOKING CANCELLED]\n\n" .
                    "Halo IT Tester (Dummy),\n\nReservasi *{$dummyCode}* telah dibatalkan.\n" .
                    "Jika ingin menjadwalkan ulang, silakan kunjungi " . config('app.url') . ".\n\n" .
                    "(Pesan simulasi terisolasi)",
            ],
            'booking_completed' => [
                'type' => 'text',
                'message' => "[IT SANDBOX — SIMULASI BOOKING COMPLETED]\n\n" .
                    "Terima kasih telah berkunjung ke *MORE Hair Studio*!\n" .
                    "Sesi reservasi *{$dummyCode}* telah selesai. Sampai jumpa di sesi berikutnya.\n\n" .
                    "(Pesan simulasi terisolasi)",
            ],
            'qr_media' => [
                'type' => 'image',
                'media_url' => $dummyQrUrl,
                'message' => "[IT SANDBOX — QR MEDIA TEST]\nKode Dummy: {$dummyCode}\nWaktu: {$ts}\n(Uji kirim gambar QR terisolasi — bukan tiket real)",
            ],
        };
    }

    /**
     * Resolve provider credentials safely (read-only) without creating any DB records.
     */
    protected function resolveProviderCredentials(string $requested = 'auto'): array
    {
        $globalEnabled = true;
        $activeProvider = null;
        $fonnteToken = null;
        $fonnteSource = 'none';
        $cloudToken = null;
        $cloudPhoneId = null;
        $cloudVersion = 'v20.0';
        $cloudSource = 'none';

        try {
            $setting = DB::table('settings')->where('key', 'whatsapp_enabled')->first();
            if ($setting) {
                $globalEnabled = filter_var($setting->value, FILTER_VALIDATE_BOOLEAN);
            }

            $rows = DB::table('whatsapp_configurations')->get();
            foreach ($rows as $row) {
                if (!empty($row->is_active)) {
                    $activeProvider = $row->provider;
                }
                if (empty($row->config)) {
                    continue;
                }
                try {
                    $cfg = json_decode(Crypt::decryptString($row->config), true) ?: [];
                } catch (\Throwable $e) {
                    $cfg = [];
                }

                if ($row->provider === 'fonnte' && !empty($cfg['token'])) {
                    $fonnteToken = $cfg['token'];
                    $fonnteSource = 'database (whatsapp_configurations)';
                } elseif ($row->provider === 'cloud_api' && !empty($cfg['token'])) {
                    $cloudToken = $cfg['token'];
                    $cloudPhoneId = $cfg['phone_number_id'] ?? null;
                    $cloudVersion = $cfg['version'] ?? 'v20.0';
                    $cloudSource = 'database (whatsapp_configurations)';
                }
            }
        } catch (\Throwable $e) {
            Log::warning('IT Console failed reading whatsapp_configurations: ' . $e->getMessage());
        }

        $cfgFonnteToken = config('whatsapp.fonnte.token') ?: config('services.fonnte.token') ?: env('FONNTE_TOKEN');
        if (empty($fonnteToken) && !empty($cfgFonnteToken)) {
            $fonnteToken = $cfgFonnteToken;
            $fonnteSource = '.env / config (FONNTE_TOKEN)';
        }

        $targetProvider = $requested;
        if ($targetProvider === 'auto') {
            if ($activeProvider === 'cloud_api' && !empty($cloudToken)) {
                $targetProvider = 'cloud_api';
            } elseif ($activeProvider === 'fonnte' && !empty($fonnteToken)) {
                $targetProvider = 'fonnte';
            } elseif (!empty($fonnteToken)) {
                $targetProvider = 'fonnte';
            } elseif (!empty($cloudToken)) {
                $targetProvider = 'cloud_api';
            } else {
                $targetProvider = $activeProvider ?: 'fonnte';
            }
        }

        if ($targetProvider === 'cloud_api') {
            return [
                'provider' => 'cloud_api',
                'configured' => !empty($cloudToken) && !empty($cloudPhoneId),
                'token' => $cloudToken,
                'phone_number_id' => $cloudPhoneId,
                'version' => $cloudVersion,
                'source' => $cloudSource,
                'global_enabled' => $globalEnabled,
            ];
        }

        return [
            'provider' => 'fonnte',
            'configured' => !empty($fonnteToken),
            'token' => $fonnteToken,
            'source' => $fonnteSource,
            'global_enabled' => $globalEnabled,
        ];
    }

    /**
     * Non-sensitive summary of WhatsApp configuration for initial page render.
     */
    protected function resolveWhatsAppDiagnostics(): array
    {
        $auto = $this->resolveProviderCredentials('auto');
        $fonnte = $this->resolveProviderCredentials('fonnte');
        $cloud = $this->resolveProviderCredentials('cloud_api');

        return [
            'global_enabled' => $auto['global_enabled'],
            'active_provider' => $auto['provider'],
            'active_configured' => $auto['configured'],
            'active_source' => $auto['source'],
            'fonnte_ready' => $fonnte['configured'],
            'fonnte_token_masked' => $this->maskSecret($fonnte['token'] ?? null),
            'cloud_ready' => $cloud['configured'],
            'cloud_phone_id' => $cloud['phone_number_id'] ?? null,
            'cloud_version' => $cloud['version'] ?? 'v20.0',
            'cloud_token_masked' => $this->maskSecret($cloud['token'] ?? null),
        ];
    }

    /**
     * Resolve SMTP credentials (DB first, fallback to Laravel mail config).
     */
    protected function resolveSmtpCredentials(): array
    {
        $host = config('mail.mailers.smtp.host');
        $port = config('mail.mailers.smtp.port', 587);
        $username = config('mail.mailers.smtp.username');
        $password = config('mail.mailers.smtp.password');
        $encryption = config('mail.mailers.smtp.encryption') ?: 'tls';
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');
        $source = '.env / config(mail)';

        try {
            $cfg = DB::table('email_configurations')->first();
            if ($cfg && !empty($cfg->host)) {
                $host = $cfg->host;
                $port = $cfg->port ?? 587;
                $username = $cfg->username ?? '';
                $encryption = $cfg->encryption ?? 'tls';
                $fromAddress = $cfg->from_address ?? $fromAddress;
                $fromName = $cfg->from_name ?? $fromName;
                $source = 'database (email_configurations)';
                if (!empty($cfg->password)) {
                    try {
                        $password = Crypt::decryptString($cfg->password);
                    } catch (\Throwable $e) {
                        $password = null;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback to config/mail.php
        }

        return compact('host', 'port', 'username', 'password', 'encryption', 'fromAddress', 'fromName', 'source');
    }

    protected function resolveSmtpDiagnostics(): array
    {
        $smtp = $this->resolveSmtpCredentials();
        return [
            'host' => $smtp['host'] ?: '-',
            'port' => $smtp['port'] ?: '-',
            'encryption' => $smtp['encryption'] ?: '-',
            'username' => $smtp['username'] ?: '-',
            'password_masked' => $this->maskSecret($smtp['password']),
            'from_address' => $smtp['fromAddress'] ?: '-',
            'source' => $smtp['source'],
        ];
    }

    protected function collectSystemSnapshot(): array
    {
        $diskFreeGb = @disk_free_space(base_path()) ? round(disk_free_space(base_path()) / 1073741824, 2) : null;
        $diskTotalGb = @disk_total_space(base_path()) ? round(disk_total_space(base_path()) / 1073741824, 2) : null;

        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => config('app.env'),
            'app_debug' => (bool) config('app.debug'),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
            'server_time' => now()->format('Y-m-d H:i:s'),
            'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 1),
            'memory_limit' => ini_get('memory_limit'),
            'disk_free_gb' => $diskFreeGb,
            'disk_total_gb' => $diskTotalGb,
            'queue_driver' => config('queue.default'),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
        ];
    }

    protected function collectBackupSummary(): array
    {
        try {
            $service = app(\App\Services\DatabaseBackupService::class);
            $backups = $service->listBackups();
            $totalBytes = array_sum(array_column($backups, 'size_bytes'));
            $last = $backups[0] ?? null;

            return [
                'schedule' => 'Setiap Hari pukul 02:00 WIB',
                'retention' => '7 Hari Otomatis (db:backup --retention=7)',
                'total_files' => count($backups),
                'total_size_formatted' => $totalBytes >= 1048576
                    ? round($totalBytes / 1048576, 2) . ' MB'
                    : ($totalBytes >= 1024 ? round($totalBytes / 1024, 2) . ' KB' : $totalBytes . ' B'),
                'last_backup' => $last,
                'recent' => array_slice($backups, 0, 5),
            ];
        } catch (\Throwable $e) {
            return [
                'schedule' => 'Setiap Hari pukul 02:00 WIB',
                'retention' => '7 Hari Otomatis',
                'total_files' => 0,
                'total_size_formatted' => '0 B',
                'last_backup' => null,
                'recent' => [],
            ];
        }
    }

    protected function collectSecuritySummary(): array
    {
        $summary = [
            'total_24h' => 0,
            'critical_high_24h' => 0,
            'failed_logins_24h' => 0,
            'attack_probes_24h' => 0,
            'server_errors_24h' => 0,
            'total_all' => 0,
        ];

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('security_events')) {
                return $summary;
            }
            $since = now()->subHours(24);
            $summary['total_all'] = DB::table('security_events')->count();
            $summary['total_24h'] = DB::table('security_events')->where('created_at', '>=', $since)->count();
            $summary['critical_high_24h'] = DB::table('security_events')
                ->where('created_at', '>=', $since)
                ->whereIn('severity', ['high', 'critical'])
                ->count();
            $summary['failed_logins_24h'] = DB::table('security_events')
                ->where('created_at', '>=', $since)
                ->whereIn('event_type', ['failed_login', 'brute_force_lockout'])
                ->count();
            $summary['attack_probes_24h'] = DB::table('security_events')
                ->where('created_at', '>=', $since)
                ->whereIn('event_type', ['sqli_attempt', 'xss_attempt', 'path_probe', 'unauthorized_it_probe'])
                ->count();
            $summary['server_errors_24h'] = DB::table('security_events')
                ->where('created_at', '>=', $since)
                ->where('event_type', 'server_error')
                ->count();
        } catch (\Throwable $e) {
            // Fail-safe
        }

        return $summary;
    }

    protected function collectActivitySummary(): array
    {
        $summary = [
            'total_24h' => 0,
            'logins_24h' => 0,
            'total_all' => 0,
        ];

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
                return $summary;
            }
            $since = now()->subHours(24);
            $summary['total_all'] = DB::table('audit_logs')->count();
            $summary['total_24h'] = DB::table('audit_logs')->where('created_at', '>=', $since)->count();
            $summary['logins_24h'] = DB::table('audit_logs')
                ->where('created_at', '>=', $since)
                ->where('action', 'auth:login')
                ->count();
        } catch (\Throwable $e) {
            // Fail-safe
        }

        return $summary;
    }

    protected function maskSecret(?string $value): string
    {
        if (empty($value)) {
            return 'Not Set';
        }
        $len = strlen($value);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }
        return substr($value, 0, 4) . str_repeat('*', min(12, $len - 6)) . substr($value, -2);
    }
}
