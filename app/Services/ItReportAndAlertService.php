<?php

namespace App\Services;

use App\Domains\System\Models\EmailConfiguration;
use App\Domains\System\Providers\SmtpEmailProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Automated Daily IT & Operations Executive Email Digest + Real-Time Incident Email Alerting.
 *
 * Default recipient: trygaming303@gmail.com (configurable via `settings.it_alert_email`).
 * Uses direct Symfony EsmtpTransport (SmtpEmailProvider) so alerts work reliably without a queue worker.
 */
class ItReportAndAlertService
{
    public const DEFAULT_RECIPIENT = 'trygaming303@gmail.com';
    private const INCIDENT_COOLDOWN_SECONDS = 900; // 15 minutes per incident signature to avoid email floods

    private static bool $isSending = false;

    /**
     * Resolve recipient email for daily IT reports and real-time incident alerts.
     */
    public static function getRecipientEmail(): string
    {
        try {
            if (Schema::hasTable('settings')) {
                $val = DB::table('settings')->where('key', 'it_alert_email')->value('value');
                if (!empty($val) && filter_var(trim($val), FILTER_VALIDATE_EMAIL)) {
                    return trim($val);
                }
            }
        } catch (\Throwable $e) {
            // Fall back to default recipient
        }

        return self::DEFAULT_RECIPIENT;
    }

    /**
     * Build SMTP configuration array (DB email_configurations first, fallback to .env / config/mail.php).
     */
    protected static function resolveSmtpConfig(): array
    {
        try {
            if (Schema::hasTable('email_configurations')) {
                $emailConfig = EmailConfiguration::where('is_active', true)->first();
                if ($emailConfig && !empty($emailConfig->host)) {
                    $password = null;
                    if (!empty($emailConfig->password)) {
                        try {
                            $password = Crypt::decryptString($emailConfig->password);
                        } catch (\Throwable $e) {
                            $password = $emailConfig->password;
                        }
                    }

                    return [
                        'host' => $emailConfig->host,
                        'port' => $emailConfig->port,
                        'username' => $emailConfig->username,
                        'password' => $password,
                        'encryption' => $emailConfig->encryption,
                        'from_address' => $emailConfig->from_address,
                        'from_name' => $emailConfig->from_name ?: 'MORE Hair Studio IT Monitor',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fall back to config/mail.php
        }

        return [
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'username' => config('mail.mailers.smtp.username'),
            'password' => config('mail.mailers.smtp.password'),
            'encryption' => config('mail.mailers.smtp.encryption'),
            'from_address' => config('mail.from.address'),
            'from_name' => 'MORE Hair Studio IT Monitor',
        ];
    }

    /**
     * Collect comprehensive daily & overall business + technical IT metrics.
     */
    public static function collectDailyMetrics(): array
    {
        $now = Carbon::now();
        $todayStart = Carbon::today();
        $since24h = $now->copy()->subHours(24);

        $data = [
            'generated_at' => $now->format('d M Y, H:i') . ' WIB',
            'date_label' => $now->format('d M Y'),
            'app_url' => rtrim((string) config('app.url'), '/'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'bookings' => [
                'today_total' => 0,
                'today_completed' => 0,
                'today_checked_in' => 0,
                'today_pending' => 0,
                'today_expired' => 0,
                'today_cancelled' => 0,
                'today_revenue' => 0.0,
                'all_total' => 0,
                'all_completed_revenue' => 0.0,
            ],
            'customers' => [
                'today_new' => 0,
                'all_total' => 0,
            ],
            'reviews' => [
                'today_new' => 0,
                'all_total' => 0,
                'avg_rating' => 0.0,
            ],
            'whatsapp' => [
                'sent_24h' => 0,
                'failed_24h' => 0,
                'total_all' => 0,
            ],
            'email' => [
                'sent_24h' => 0,
                'failed_24h' => 0,
            ],
            'security' => [
                'total_24h' => 0,
                'critical_24h' => 0,
                'high_24h' => 0,
                'recent_incidents' => [],
            ],
            'telemetry' => [
                'visits_24h' => 0,
                'unique_visitors_24h' => 0,
                'events_24h' => 0,
                'audit_actions_24h' => 0,
            ],
            'sla' => SystemHealthService::getSlaSummary(),
            'backup' => [
                'count' => 0,
                'latest_name' => 'Belum ada backup',
                'latest_at' => '-',
                'latest_size' => '-',
            ],
        ];

        try {
            if (Schema::hasTable('bookings')) {
                $data['bookings']['today_total'] = DB::table('bookings')->where('created_at', '>=', $todayStart)->count();
                $data['bookings']['today_completed'] = DB::table('bookings')->whereDate('booking_date', $todayStart)->where('status', 'completed')->count();
                $data['bookings']['today_checked_in'] = DB::table('bookings')->whereDate('booking_date', $todayStart)->whereIn('status', ['checked_in', 'pending_completion_approval'])->count();
                $data['bookings']['today_pending'] = DB::table('bookings')->whereDate('booking_date', $todayStart)->whereIn('status', ['pending', 'confirmed'])->count();
                $data['bookings']['today_expired'] = DB::table('bookings')->whereDate('booking_date', $todayStart)->where('status', 'expired')->count();
                $data['bookings']['today_cancelled'] = DB::table('bookings')->whereDate('booking_date', $todayStart)->where('status', 'cancelled')->count();
                $data['bookings']['today_revenue'] = (float) DB::table('bookings')->whereDate('booking_date', $todayStart)->where('status', 'completed')->sum('net_amount');
                $data['bookings']['all_total'] = DB::table('bookings')->count();
                $data['bookings']['all_completed_revenue'] = (float) DB::table('bookings')->where('status', 'completed')->sum('net_amount');
            }

            if (Schema::hasTable('customers')) {
                $data['customers']['today_new'] = DB::table('customers')->where('created_at', '>=', $todayStart)->count();
                $data['customers']['all_total'] = DB::table('customers')->count();
            }

            if (Schema::hasTable('reviews')) {
                $data['reviews']['today_new'] = DB::table('reviews')->where('created_at', '>=', $todayStart)->count();
                $data['reviews']['all_total'] = DB::table('reviews')->where('status', 'approved')->count();
                $avg = DB::table('reviews')->where('status', 'approved')->avg('rating');
                $data['reviews']['avg_rating'] = $avg ? round((float) $avg, 2) : 0.0;
            }

            if (Schema::hasTable('whatsapp_messages')) {
                $data['whatsapp']['sent_24h'] = DB::table('whatsapp_messages')
                    ->where('created_at', '>=', $since24h)
                    ->whereIn('status', ['SENT', 'DELIVERED', 'READ'])
                    ->count();
                $data['whatsapp']['failed_24h'] = DB::table('whatsapp_messages')
                    ->where('created_at', '>=', $since24h)
                    ->where('status', 'FAILED')
                    ->count();
                $data['whatsapp']['total_all'] = DB::table('whatsapp_messages')->count();
            }

            if (Schema::hasTable('email_logs')) {
                $data['email']['sent_24h'] = DB::table('email_logs')
                    ->where('created_at', '>=', $since24h)
                    ->where('status', 'SENT')
                    ->count();
                $data['email']['failed_24h'] = DB::table('email_logs')
                    ->where('created_at', '>=', $since24h)
                    ->where('status', 'FAILED')
                    ->count();
            }

            if (Schema::hasTable('security_events')) {
                $data['security']['total_24h'] = DB::table('security_events')->where('created_at', '>=', $since24h)->count();
                $data['security']['critical_24h'] = DB::table('security_events')->where('created_at', '>=', $since24h)->where('severity', 'critical')->count();
                $data['security']['high_24h'] = DB::table('security_events')->where('created_at', '>=', $since24h)->where('severity', 'high')->count();
                $data['security']['recent_incidents'] = DB::table('security_events')
                    ->where('created_at', '>=', $since24h)
                    ->whereIn('severity', ['critical', 'high'])
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get()
                    ->map(fn($r) => [
                        'time' => Carbon::parse($r->created_at)->format('d/m H:i'),
                        'severity' => strtoupper((string) $r->severity),
                        'type' => (string) $r->event_type,
                        'ip' => (string) ($r->ip_address ?? '-'),
                        'summary' => (string) ($r->summary ?? '-'),
                    ])
                    ->all();
            }

            if (Schema::hasTable('visit_logs')) {
                $data['telemetry']['visits_24h'] = DB::table('visit_logs')->where('created_at', '>=', $since24h)->count();
                if (Schema::hasColumn('visit_logs', 'visitor_id')) {
                    $data['telemetry']['unique_visitors_24h'] = DB::table('visit_logs')
                        ->where('created_at', '>=', $since24h)
                        ->whereNotNull('visitor_id')
                        ->distinct('visitor_id')
                        ->count('visitor_id');
                }
            }

            if (Schema::hasTable('customer_telemetry_events')) {
                $data['telemetry']['events_24h'] = DB::table('customer_telemetry_events')->where('created_at', '>=', $since24h)->count();
            }

            if (Schema::hasTable('audit_logs')) {
                $data['telemetry']['audit_actions_24h'] = DB::table('audit_logs')->where('created_at', '>=', $since24h)->count();
            }

            // Latest database backup file inspection
            $backupDir = storage_path('app/backups');
            if (is_dir($backupDir)) {
                $files = glob($backupDir . '/*.{sql,sql.gz,gz,zip}', GLOB_BRACE) ?: [];
                usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
                $data['backup']['count'] = count($files);
                if (!empty($files)) {
                    $latest = $files[0];
                    $data['backup']['latest_name'] = basename($latest);
                    $data['backup']['latest_at'] = Carbon::createFromTimestamp(filemtime($latest))->format('d M Y H:i') . ' WIB';
                    $data['backup']['latest_size'] = round(filesize($latest) / 1024, 1) . ' KB';
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ItReportAndAlertService::collectDailyMetrics partial error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Send the comprehensive Daily IT & Operations Report email to trygaming303@gmail.com.
     */
    public static function sendDailyReport(?string $overrideEmail = null): array
    {
        $to = ($overrideEmail && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL))
            ? trim($overrideEmail)
            : self::getRecipientEmail();

        $start = microtime(true);
        $m = self::collectDailyMetrics();

        $hasIncidents = ($m['security']['critical_24h'] + $m['security']['high_24h'] + $m['whatsapp']['failed_24h'] + $m['email']['failed_24h'] + ($m['sla']['incidents_24h'] ?? 0)) > 0;
        $statusTag = $hasIncidents ? 'PERLU PERHATIAN' : 'SEMUA NORMAL';
        $statusBg = $hasIncidents ? '#fef3c7' : '#ecfdf5';
        $statusFg = $hasIncidents ? '#92400e' : '#065f46';

        $subject = "[LAPORAN HARIAN IT] MORE Hair Studio — {$m['date_label']} ({$statusTag})";

        $todayRev = 'Rp ' . number_format($m['bookings']['today_revenue'], 0, ',', '.');
        $allRev = 'Rp ' . number_format($m['bookings']['all_completed_revenue'], 0, ',', '.');
        $sla24 = number_format((float) ($m['sla']['uptime_24h'] ?? 100), 2) . '%';
        $sla30 = number_format((float) ($m['sla']['uptime_30d'] ?? 100), 2) . '%';
        $dbLat = number_format((float) ($m['sla']['avg_db_latency_24h'] ?? 0), 2) . ' ms';
        $itConsoleUrl = $m['app_url'] . '/admin/_it-console?section=system';

        $incidentRowsHtml = '';
        if (!empty($m['security']['recent_incidents'])) {
            foreach ($m['security']['recent_incidents'] as $inc) {
                $incidentRowsHtml .= "<tr style='border-bottom:1px solid #e5e7eb;'>"
                    . "<td style='padding:6px 8px;font-family:monospace;font-size:11px;color:#4b5563;'>" . e($inc['time']) . "</td>"
                    . "<td style='padding:6px 8px;font-weight:bold;font-size:11px;color:#b91c1c;'>" . e($inc['severity']) . "</td>"
                    . "<td style='padding:6px 8px;font-size:11px;color:#111827;'>" . e($inc['type']) . " (" . e($inc['ip']) . ")</td>"
                    . "<td style='padding:6px 8px;font-size:11px;color:#374151;'>" . e($inc['summary']) . "</td>"
                    . "</tr>";
            }
        } else {
            $incidentRowsHtml = "<tr><td colspan='4' style='padding:10px 8px;text-align:center;color:#065f46;font-size:12px;'>Tidak ada insiden keamanan kritis/tinggi dalam 24 jam terakhir.</td></tr>";
        }

        $html = "
        <div style='font-family:Arial,Helvetica,sans-serif;max-width:680px;margin:0 auto;color:#111827;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;'>
            <div style='background:#0f172a;color:#ffffff;padding:22px 26px;'>
                <div style='font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#94a3b8;font-weight:bold;'>MORE Hair Studio — Dashboard Teknis IT</div>
                <h1 style='margin:6px 0 4px 0;font-size:20px;font-weight:bold;'>Laporan Harian Sistem &amp; Operasional</h1>
                <div style='font-size:12px;color:#cbd5e1;'>Dibuat otomatis pada {$m['generated_at']} &bull; PHP {$m['php_version']} &bull; Laravel {$m['laravel_version']}</div>
            </div>

            <div style='padding:22px 26px;'>
                <div style='background:{$statusBg};color:{$statusFg};padding:10px 14px;border-radius:10px;font-size:12.5px;font-weight:bold;margin-bottom:20px;'>
                    Status Ringkas 24 Jam Terakhir: {$statusTag} &bull; SLA Uptime 24j: {$sla24} &bull; Latensi DB: {$dbLat}
                </div>

                <h2 style='font-size:13px;text-transform:uppercase;letter-spacing:0.6px;color:#0f172a;border-bottom:1px solid #e5e7eb;padding-bottom:6px;margin:0 0 10px 0;'>1. Operasional Reservasi &amp; Pendapatan</h2>
                <table style='width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:18px;'>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Order Baru Hari Ini</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['bookings']['today_total']} order</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Jadwal Hari Ini (Selesai / Check-In / Menunggu)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['bookings']['today_completed']} selesai &bull; {$m['bookings']['today_checked_in']} check-in &bull; {$m['bookings']['today_pending']} menunggu</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Hangus (No-Show) / Dibatalkan Hari Ini</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['bookings']['today_expired']} hangus &bull; {$m['bookings']['today_cancelled']} batal</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Pendapatan Bersih Hari Ini</td><td style='padding:7px 0;text-align:right;font-weight:bold;color:#065f46;'>{$todayRev}</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Akumulasi Total Reservasi &amp; Pendapatan</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>" . number_format($m['bookings']['all_total']) . " order ({$allRev})</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Pelanggan CRM (Baru Hari Ini / Total)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>+{$m['customers']['today_new']} baru / " . number_format($m['customers']['all_total']) . " total</td></tr>
                    <tr><td style='padding:7px 0;color:#4b5563;'>Testimoni &amp; Review Web (Hari Ini / Total / Rata-rata)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>+{$m['reviews']['today_new']} baru / {$m['reviews']['all_total']} tayang ({$m['reviews']['avg_rating']}/5)</td></tr>
                </table>

                <h2 style='font-size:13px;text-transform:uppercase;letter-spacing:0.6px;color:#0f172a;border-bottom:1px solid #e5e7eb;padding-bottom:6px;margin:0 0 10px 0;'>2. Gateway Notifikasi (WhatsApp &amp; Email — 24 Jam)</h2>
                <table style='width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:18px;'>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>WhatsApp Terkirim / Gagal (24 Jam)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['whatsapp']['sent_24h']} terkirim &bull; <span style='color:" . ($m['whatsapp']['failed_24h'] > 0 ? '#b91c1c' : '#065f46') . ";'>{$m['whatsapp']['failed_24h']} gagal</span></td></tr>
                    <tr><td style='padding:7px 0;color:#4b5563;'>Email SMTP Terkirim / Gagal (24 Jam)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['email']['sent_24h']} terkirim &bull; <span style='color:" . ($m['email']['failed_24h'] > 0 ? '#b91c1c' : '#065f46') . ";'>{$m['email']['failed_24h']} gagal</span></td></tr>
                </table>

                <h2 style='font-size:13px;text-transform:uppercase;letter-spacing:0.6px;color:#0f172a;border-bottom:1px solid #e5e7eb;padding-bottom:6px;margin:0 0 10px 0;'>3. Kesehatan Sistem, SLA, Backup &amp; Telemetri</h2>
                <table style='width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:18px;'>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>SLA Uptime (24 Jam / 30 Hari)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$sla24} / {$sla30} ({$m['sla']['checks_24h']} cek)</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Rata-rata Latensi Database (24 Jam)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$dbLat}</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Auto-Backup Database Terakhir ({$m['backup']['count']} file)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>" . e($m['backup']['latest_name']) . " ({$m['backup']['latest_size']} • {$m['backup']['latest_at']})</td></tr>
                    <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;'>Kunjungan &amp; Interaksi Telemetri (24 Jam)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['telemetry']['visits_24h']} kunjungan ({$m['telemetry']['unique_visitors_24h']} unik) &bull; {$m['telemetry']['events_24h']} event</td></tr>
                    <tr><td style='padding:7px 0;color:#4b5563;'>Aktivitas Audit Admin &amp; Event Keamanan (24 Jam)</td><td style='padding:7px 0;text-align:right;font-weight:bold;'>{$m['telemetry']['audit_actions_24h']} audit &bull; {$m['security']['total_24h']} event keamanan ({$m['security']['critical_24h']} critical, {$m['security']['high_24h']} high)</td></tr>
                </table>

                <h2 style='font-size:13px;text-transform:uppercase;letter-spacing:0.6px;color:#0f172a;border-bottom:1px solid #e5e7eb;padding-bottom:6px;margin:0 0 10px 0;'>4. Ringkasan Insiden Kritis / Tinggi (24 Jam Terakhir)</h2>
                <table style='width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin-bottom:20px;'>
                    <thead>
                        <tr style='background:#f8fafc;border-bottom:1px solid #e5e7eb;font-size:11px;color:#475569;text-align:left;'>
                            <th style='padding:7px 8px;'>Waktu</th>
                            <th style='padding:7px 8px;'>Level</th>
                            <th style='padding:7px 8px;'>Tipe / IP</th>
                            <th style='padding:7px 8px;'>Ringkasan</th>
                        </tr>
                    </thead>
                    <tbody>{$incidentRowsHtml}</tbody>
                </table>

                <div style='text-align:center;margin:22px 0 8px 0;'>
                    <a href='{$itConsoleUrl}' style='display:inline-block;padding:11px 22px;background:#0f172a;color:#ffffff;text-decoration:none;font-size:12px;font-weight:bold;border-radius:8px;'>Buka Dashboard Teknis IT</a>
                </div>
            </div>

            <div style='background:#f8fafc;border-top:1px solid #e5e7eb;padding:12px 26px;font-size:11px;color:#64748b;text-align:center;'>
                Email otomatis harian dari Sistem Monitoring IT MORE Hair Studio ({$m['app_url']}).
            </div>
        </div>";

        $smtp = new SmtpEmailProvider(self::resolveSmtpConfig());
        $ok = $smtp->sendEmail($to, $subject, $html);
        $latencyMs = round((microtime(true) - $start) * 1000, 1);

        return [
            'success' => $ok,
            'to' => $to,
            'subject' => $subject,
            'latency_ms' => $latencyMs,
            'message' => $ok
                ? "Laporan Harian IT berhasil dikirim ke {$to} ({$latencyMs} ms)."
                : ('Gagal mengirim Laporan Harian IT: ' . ($smtp->getLastError() ?: 'SMTP Error')),
            'metrics' => $m,
        ];
    }

    /**
     * Send an instant real-time Incident Email Alert to trygaming303@gmail.com.
     * Includes anti-recursion guard + 15-minute cooldown per incident signature to prevent flooding.
     */
    public static function sendIncidentAlert(
        string $incidentType,
        string $severity,
        string $title,
        array $details = [],
        ?string $dedupeKey = null,
        bool $bypassCooldown = false,
        ?string $overrideEmail = null
    ): array {
        if (self::$isSending) {
            return ['success' => false, 'skipped' => true, 'message' => 'Skipped recursive alert.'];
        }

        // Skip sending automated alerts during PHPUnit tests
        if (app()->runningUnitTests()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Skipped in unit test mode.'];
        }

        $to = ($overrideEmail && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL))
            ? trim($overrideEmail)
            : self::getRecipientEmail();

        $cooldownKey = 'it_incident_alert:' . md5($dedupeKey ?: ($incidentType . '|' . $title));
        if (!$bypassCooldown) {
            try {
                if (Cache::has($cooldownKey)) {
                    return ['success' => false, 'skipped' => true, 'message' => 'Cooldown active (15m) untuk insiden serupa.'];
                }
                Cache::put($cooldownKey, now()->toDateTimeString(), self::INCIDENT_COOLDOWN_SECONDS);
            } catch (\Throwable $e) {
                // Continue even if cache backend itself is the incident!
            }
        }

        self::$isSending = true;
        $start = microtime(true);

        try {
            $sevUpper = strtoupper($severity);
            $badgeBg = in_array($sevUpper, ['CRITICAL', 'DOWN'], true) ? '#991b1b' : '#b45309';
            $occurredAt = Carbon::now()->format('d M Y, H:i:s') . ' WIB';
            $appUrl = rtrim((string) config('app.url'), '/');
            $itConsoleUrl = $appUrl . '/admin/_it-console?section=security';

            $subject = "[ALERT INSIDEN {$sevUpper}] {$title} — MORE Hair Studio";

            $detailRows = '';
            foreach ($details as $label => $val) {
                $valStr = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $val;
                $detailRows .= "<tr style='border-bottom:1px solid #f3f4f6;'>"
                    . "<td style='padding:7px 0;color:#4b5563;width:36%;font-weight:bold;vertical-align:top;'>" . e((string) $label) . "</td>"
                    . "<td style='padding:7px 0;color:#111827;font-family:monospace;font-size:12px;word-break:break-all;'>" . nl2br(e($valStr)) . "</td>"
                    . "</tr>";
            }

            $html = "
            <div style='font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;background:#ffffff;border:2px solid {$badgeBg};border-radius:14px;overflow:hidden;'>
                <div style='background:{$badgeBg};color:#ffffff;padding:18px 24px;'>
                    <div style='font-size:11px;letter-spacing:1.2px;text-transform:uppercase;font-weight:bold;opacity:0.9;'>MORE Hair Studio — Real-Time IT Incident Alert</div>
                    <h1 style='margin:6px 0 4px 0;font-size:18px;font-weight:bold;'>[{$sevUpper}] " . e($title) . "</h1>
                    <div style='font-size:12px;opacity:0.9;'>Waktu Deteksi: {$occurredAt} &bull; Tipe: " . e($incidentType) . "</div>
                </div>

                <div style='padding:20px 24px;'>
                    <p style='margin:0 0 14px 0;font-size:13px;line-height:1.5;color:#1f2937;'>
                        Sistem pemantauan otomatis <strong>MORE Hair Studio</strong> mendeteksi insiden yang memerlukan pemeriksaan segera:
                    </p>

                    <table style='width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:18px;'>
                        <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;width:36%;font-weight:bold;'>Jenis Insiden</td><td style='padding:7px 0;color:#111827;font-family:monospace;font-size:12px;'>" . e($incidentType) . "</td></tr>
                        <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;font-weight:bold;'>Tingkat Keparahan</td><td style='padding:7px 0;color:{$badgeBg};font-weight:bold;'>{$sevUpper}</td></tr>
                        <tr style='border-bottom:1px solid #f3f4f6;'><td style='padding:7px 0;color:#4b5563;font-weight:bold;'>Lingkungan Server</td><td style='padding:7px 0;color:#111827;font-family:monospace;font-size:12px;'>" . e(strtoupper((string) config('app.env'))) . " (" . e($appUrl) . ") &bull; PHP " . PHP_VERSION . "</td></tr>
                        {$detailRows}
                    </table>

                    <div style='text-align:center;margin:20px 0 6px 0;'>
                        <a href='{$itConsoleUrl}' style='display:inline-block;padding:11px 22px;background:#0f172a;color:#ffffff;text-decoration:none;font-size:12px;font-weight:bold;border-radius:8px;'>Periksa Sekarang di IT Console</a>
                    </div>
                </div>

                <div style='background:#f8fafc;border-top:1px solid #e5e7eb;padding:10px 24px;font-size:11px;color:#64748b;text-align:center;'>
                    Alert otomatis real-time MORE Hair Studio (cooldown anti-spam 15 menit per jenis insiden yang sama).
                </div>
            </div>";

            $smtp = new SmtpEmailProvider(self::resolveSmtpConfig());
            $ok = $smtp->sendEmail($to, $subject, $html);
            $latencyMs = round((microtime(true) - $start) * 1000, 1);

            return [
                'success' => $ok,
                'to' => $to,
                'subject' => $subject,
                'latency_ms' => $latencyMs,
                'message' => $ok
                    ? "Email Alert Insiden berhasil dikirim ke {$to} ({$latencyMs} ms)."
                    : ('Gagal kirim Alert Insiden: ' . ($smtp->getLastError() ?: 'SMTP Error')),
            ];
        } catch (\Throwable $e) {
            Log::error('ItReportAndAlertService::sendIncidentAlert failed: ' . $e->getMessage());
            return ['success' => false, 'to' => $to, 'message' => $e->getMessage()];
        } finally {
            self::$isSending = false;
        }
    }
}
