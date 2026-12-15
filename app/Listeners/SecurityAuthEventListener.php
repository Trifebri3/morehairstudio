<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Records authentication activity (Login, Logout) into `audit_logs`
 * and security incidents (Failed Login, Brute-Force Lockout) into `security_events`.
 */
class SecurityAuthEventListener
{
    public function handleLogin(Login $event): void
    {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return;
            }
            $req = request();
            DB::table('audit_logs')->insert([
                'user_id' => $event->user?->getAuthIdentifier(),
                'action' => 'auth:login',
                'model_type' => 'auth',
                'model_id' => $event->user?->getAuthIdentifier(),
                'old_values' => null,
                'new_values' => json_encode([
                    'email' => $event->user->email ?? null,
                    'role' => $event->user->role ?? null,
                    'user_agent' => Str::limit((string) $req->userAgent(), 200),
                ]),
                'ip_address' => $req->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fail-safe
        }
    }

    public function handleLogout(Logout $event): void
    {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return;
            }
            $req = request();
            DB::table('audit_logs')->insert([
                'user_id' => $event->user?->getAuthIdentifier(),
                'action' => 'auth:logout',
                'model_type' => 'auth',
                'model_id' => $event->user?->getAuthIdentifier(),
                'old_values' => null,
                'new_values' => json_encode([
                    'email' => $event->user->email ?? null,
                    'role' => $event->user->role ?? null,
                ]),
                'ip_address' => $req->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fail-safe
        }
    }

    public function handleFailed(Failed $event): void
    {
        try {
            if (!Schema::hasTable('security_events')) {
                return;
            }
            $req = request();
            $ip = $req->ip();
            $attemptedEmail = $event->credentials['email'] ?? ($req->input('email') ?? 'unknown');

            // Escalate severity if repeated failures from same IP in last 15 minutes
            $recentFailures = DB::table('security_events')
                ->where('event_type', 'failed_login')
                ->where('ip_address', $ip)
                ->where('created_at', '>=', now()->subMinutes(15))
                ->count();

            $severity = $recentFailures >= 4 ? 'critical' : ($recentFailures >= 2 ? 'high' : 'medium');

            DB::table('security_events')->insert([
                'event_type' => 'failed_login',
                'severity' => $severity,
                'ip_address' => $ip,
                'user_id' => $event->user?->getAuthIdentifier(),
                'method' => $req->method(),
                'url' => Str::limit($req->fullUrl(), 490),
                'user_agent' => Str::limit((string) $req->userAgent(), 490),
                'status_code' => 401,
                'summary' => "Login gagal untuk email '{$attemptedEmail}' (percobaan ke-" . ($recentFailures + 1) . " dalam 15 menit).",
                'payload' => json_encode([
                    'email' => $attemptedEmail,
                    'recent_failures_15m' => $recentFailures + 1,
                ]),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fail-safe
        }
    }

    public function handleLockout(Lockout $event): void
    {
        try {
            if (!Schema::hasTable('security_events')) {
                return;
            }
            $req = $event->request;
            DB::table('security_events')->insert([
                'event_type' => 'brute_force_lockout',
                'severity' => 'critical',
                'ip_address' => $req->ip(),
                'user_id' => null,
                'method' => $req->method(),
                'url' => Str::limit($req->fullUrl(), 490),
                'user_agent' => Str::limit((string) $req->userAgent(), 490),
                'status_code' => 429,
                'summary' => 'Akun/IP terkena lockout karena terlalu banyak percobaan login gagal (indikasi brute-force).',
                'payload' => json_encode([
                    'email' => $req->input('email'),
                ]),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fail-safe
        }
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
            Lockout::class => 'handleLockout',
        ];
    }
}
