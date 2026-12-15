<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Security Threat Detection & Admin Activity Audit Middleware.
 *
 * - Detects & logs attack probes (SQLi, XSS, path traversal, scanner probes, 403/429/500, unauthorized IT Console access) into `security_events`.
 * - Records authenticated admin/outlet/stylist mutating actions into `audit_logs`.
 * - Strictly excludes `/admin/_it-console/*` sandbox test endpoints from `audit_logs` so IT sandbox stays 100% isolated.
 * - Completely fail-safe: never interrupts application flow if logging fails.
 */
class SecurityAuditMiddleware
{
    private const SENSITIVE_KEYS = [
        '_token', '_method', 'password', 'password_confirmation', 'current_password',
        'token', 'secret', 'api_key', 'access_token', 'cloud_token', 'fonnte_token',
        'midtrans_server_key', 'server_key', 'client_key',
    ];

    public function handle(Request $request, Closure $next)
    {
        $isItSandbox = $request->is('admin/_it-console*');
        $user = auth()->user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();

        // 1. Pre-response attack signature scan (skip authenticated super_admin CMS/SQL editors to prevent false positives)
        $detectedThreat = null;
        if (!$isSuperAdmin) {
            $detectedThreat = $this->detectAttackSignature($request);
        }

        // Non-super_admin attempting to access Hidden IT Console
        if ($isItSandbox && !$isSuperAdmin) {
            $detectedThreat = [
                'event_type' => 'unauthorized_it_probe',
                'severity' => 'high',
                'summary' => 'Percobaan akses tidak sah ke Hidden IT Console (/admin/_it-console).',
            ];
        }

        $response = $next($request);
        $statusCode = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : 200;

        try {
            // 2. Log detected threat signature
            if ($detectedThreat !== null) {
                $this->recordSecurityEvent($request, $detectedThreat['event_type'], $detectedThreat['severity'], $statusCode, $detectedThreat['summary']);
            } elseif (in_array($statusCode, [403, 429], true)) {
                $this->recordSecurityEvent(
                    $request,
                    $statusCode === 429 ? 'rate_limited' : 'forbidden_access',
                    $statusCode === 429 ? 'high' : 'medium',
                    $statusCode,
                    $statusCode === 429
                        ? 'Permintaan diblokir oleh rate limiter (HTTP 429).'
                        : 'Akses ditolak (HTTP 403 Forbidden).'
                );
            } elseif ($statusCode >= 500) {
                $this->recordSecurityEvent(
                    $request,
                    'server_error',
                    'critical',
                    $statusCode,
                    "Terjadi error server HTTP {$statusCode} pada {$request->method()} /{$request->path()}"
                );
            }

            // 3. Log authenticated state-changing activities (strictly exclude IT sandbox so sandbox = 0 DB writes)
            if (!$isItSandbox && $user && $this->shouldAuditActivity($request)) {
                $this->recordActivityAudit($request, $user->id, $statusCode);
            }
        } catch (\Throwable $e) {
            // Fail-safe: never break user requests due to telemetry
        }

        return $response;
    }

    protected function detectAttackSignature(Request $request): ?array
    {
        $path = '/' . ltrim($request->path(), '/');
        $fullUrl = $request->fullUrl();
        $rawQuery = (string) $request->getQueryString();
        $decodedQuery = urldecode($rawQuery);

        // A. Sensitive file & vulnerability scanner probes
        $scannerPatterns = [
            '/(^|\/)\.env($|\/|\?)/i',
            '/(^|\/)\.git($|\/)/i',
            '/wp-login\.php|wp-admin|xmlrpc\.php|phpmyadmin|pma\/|adminer\.php/i',
            '/\.\.\/|\.\.\\\\|\/etc\/passwd|\/proc\/self/i',
            '/phpinfo\.php|shell\.php|cmd\.php|eval-stdin\.php/i',
        ];
        foreach ($scannerPatterns as $pattern) {
            if (preg_match($pattern, $path) || preg_match($pattern, $decodedQuery)) {
                return [
                    'event_type' => 'path_probe',
                    'severity' => 'high',
                    'summary' => "Deteksi pemindaian path sensitif / traversal: {$path}",
                ];
            }
        }

        // Combine query + text inputs (bounded to 4 KB for speed)
        $inspectStr = $decodedQuery;
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $inputSlice = $this->sanitizeInputs($request->except(self::SENSITIVE_KEYS));
            $inspectStr .= ' ' . substr(json_encode($inputSlice) ?: '', 0, 4096);
        }

        if (trim($inspectStr) === '') {
            return null;
        }

        // B. SQL Injection signatures
        $sqliPatterns = [
            '/\bunion\s+(all\s+)?select\b/i',
            '/\b(or|and)\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+[\'"]?/i',
            '/\b(sleep|benchmark|waitfor\s+delay)\s*\(/i',
            '/\b(drop|truncate|alter)\s+table\b/i',
            '/information_schema\./i',
        ];
        foreach ($sqliPatterns as $pattern) {
            if (preg_match($pattern, $inspectStr)) {
                return [
                    'event_type' => 'sqli_attempt',
                    'severity' => 'critical',
                    'summary' => "Indikasi percobaan SQL Injection pada {$request->method()} {$path}",
                ];
            }
        }

        // C. XSS signatures
        $xssPatterns = [
            '/<\s*script\b/i',
            '/javascript\s*:/i',
            '/\bon(error|load|mouseover|click)\s*=/i',
            '/document\.cookie/i',
        ];
        foreach ($xssPatterns as $pattern) {
            if (preg_match($pattern, $inspectStr)) {
                return [
                    'event_type' => 'xss_attempt',
                    'severity' => 'high',
                    'summary' => "Indikasi percobaan XSS pada {$request->method()} {$path}",
                ];
            }
        }

        return null;
    }

    protected function shouldAuditActivity(Request $request): bool
    {
        if ($request->is('impersonate/*')) {
            return true;
        }

        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return false;
        }

        return $request->is('admin/*')
            || $request->is('outlet/*')
            || $request->is('stylist/*')
            || $request->is('profile*')
            || $request->is('password*');
    }

    protected function recordSecurityEvent(Request $request, string $type, string $severity, int $statusCode, string $summary): void
    {
        if (!Schema::hasTable('security_events')) {
            return;
        }

        DB::table('security_events')->insert([
            'event_type' => $type,
            'severity' => $severity,
            'ip_address' => $request->ip(),
            'user_id' => auth()->id(),
            'method' => $request->method(),
            'url' => Str::limit($request->fullUrl(), 490),
            'user_agent' => Str::limit((string) $request->userAgent(), 490),
            'status_code' => $statusCode,
            'summary' => Str::limit($summary, 500),
            'payload' => json_encode([
                'path' => '/' . ltrim($request->path(), '/'),
                'query' => $this->sanitizeInputs($request->query()),
            ]),
            'created_at' => now(),
        ]);

        // Real-time Incident Email Alert for high/critical security threats or HTTP 500 server errors
        if (in_array(strtolower($severity), ['high', 'critical'], true)) {
            \App\Services\ItReportAndAlertService::sendIncidentAlert(
                'security_' . $type,
                $severity,
                Str::limit($summary, 110),
                [
                    'Tipe Event' => $type,
                    'HTTP Status' => $statusCode,
                    'IP Penyerang / Klien' => $request->ip() ?: '-',
                    'Method & URL' => $request->method() . ' ' . Str::limit($request->fullUrl(), 240),
                    'User Agent' => Str::limit((string) $request->userAgent(), 180),
                    'Ringkasan' => $summary,
                ],
                'security_' . $type . '_' . $request->ip()
            );
        }
    }

    protected function recordActivityAudit(Request $request, int $userId, int $statusCode): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        $routeName = $request->route()?->getName() ?: trim($request->path(), '/');
        $action = strtolower($request->method()) . ':' . $routeName;

        $sanitized = $this->sanitizeInputs($request->except(self::SENSITIVE_KEYS));

        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'action' => Str::limit($action, 190),
            'model_type' => 'http_activity',
            'model_id' => null,
            'old_values' => null,
            'new_values' => json_encode([
                'method' => $request->method(),
                'path' => '/' . ltrim($request->path(), '/'),
                'status' => $statusCode,
                'input' => $sanitized,
            ]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    protected function sanitizeInputs(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $val) {
            $lower = strtolower((string) $key);
            if (
                in_array($lower, self::SENSITIVE_KEYS, true)
                || str_contains($lower, 'password')
                || str_contains($lower, 'secret')
                || str_contains($lower, 'token')
            ) {
                $clean[$key] = '[MASKED]';
                continue;
            }
            if (is_array($val)) {
                $clean[$key] = '[array:' . count($val) . ']';
            } elseif (is_object($val)) {
                $clean[$key] = '[file/object]';
            } else {
                $clean[$key] = Str::limit((string) $val, 120);
            }
        }
        return $clean;
    }
}
