<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Captures & evaluates System Health and SLA uptime metrics.
 */
class SystemHealthService
{
    /**
     * Run a full system health check and optionally persist a snapshot into `system_health_snapshots`.
     */
    public static function capture(bool $persist = true): array
    {
        // 1. Database probe
        $dbOk = false;
        $dbLatency = 0.0;
        $dbVersion = 'unknown';
        $dbError = null;
        $t0 = microtime(true);
        try {
            DB::select('SELECT 1 AS ok');
            $dbLatency = round((microtime(true) - $t0) * 1000, 2);
            $ver = DB::selectOne('SELECT VERSION() AS ver');
            $dbVersion = $ver->ver ?? 'unknown';
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbLatency = round((microtime(true) - $t0) * 1000, 2);
            $dbError = $e->getMessage();
        }

        // 2. Cache probe
        $cacheOk = false;
        $cacheLatency = 0.0;
        $cacheError = null;
        $t1 = microtime(true);
        $probeKey = 'sla_probe_' . Str::random(8);
        try {
            Cache::put($probeKey, 'ok', 10);
            $cacheOk = Cache::get($probeKey) === 'ok';
            Cache::forget($probeKey);
            $cacheLatency = round((microtime(true) - $t1) * 1000, 2);
        } catch (\Throwable $e) {
            $cacheLatency = round((microtime(true) - $t1) * 1000, 2);
            $cacheError = $e->getMessage();
        }

        // 3. Storage & Disk
        $storageOk = is_writable(storage_path('logs')) && is_writable(storage_path('framework/views'));
        $diskFree = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());
        $diskFreeGb = $diskFree !== false ? round($diskFree / 1073741824, 2) : null;
        $diskTotalGb = $diskTotal !== false ? round($diskTotal / 1073741824, 2) : null;
        $diskUsedPct = ($diskFree !== false && $diskTotal !== false && $diskTotal > 0)
            ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1)
            : null;

        // 4. Queue & Errors
        $pendingJobs = 0;
        $failedJobs = 0;
        $errorsLastHour = 0;
        if ($dbOk) {
            try {
                if (Schema::hasTable('jobs')) {
                    $pendingJobs = DB::table('jobs')->count();
                }
                if (Schema::hasTable('failed_jobs')) {
                    $failedJobs = DB::table('failed_jobs')->count();
                }
                if (Schema::hasTable('security_events')) {
                    $errorsLastHour = DB::table('security_events')
                        ->where('event_type', 'server_error')
                        ->where('created_at', '>=', now()->subHour())
                        ->count();
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        $memoryMb = round(memory_get_usage(true) / 1048576, 1);

        // Determine overall SLA status
        $status = 'healthy';
        if (!$dbOk || !$storageOk) {
            $status = 'down';
        } elseif (!$cacheOk || $dbLatency > 500 || $failedJobs > 5 || $errorsLastHour > 5 || ($diskUsedPct !== null && $diskUsedPct > 90)) {
            $status = 'degraded';
        }

        $snapshot = [
            'status' => $status,
            'db_ok' => $dbOk,
            'db_latency_ms' => $dbLatency,
            'cache_ok' => $cacheOk,
            'cache_latency_ms' => $cacheLatency,
            'storage_ok' => $storageOk,
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
            'disk_free_gb' => $diskFreeGb,
            'disk_used_pct' => $diskUsedPct,
            'memory_usage_mb' => $memoryMb,
            'errors_last_hour' => $errorsLastHour,
            'details' => [
                'db_version' => $dbVersion,
                'db_error' => $dbError,
                'cache_driver' => config('cache.default'),
                'cache_error' => $cacheError,
                'queue_driver' => config('queue.default'),
                'disk_total_gb' => $diskTotalGb,
                'public_storage_linked' => file_exists(public_path('storage')),
                'meta_pixel_ready' => file_exists(resource_path('views/partials/meta-pixel.blade.php')),
            ],
            'checked_at' => now(),
        ];

        if ($persist && $dbOk && Schema::hasTable('system_health_snapshots')) {
            try {
                DB::table('system_health_snapshots')->insert([
                    'status' => $snapshot['status'],
                    'db_ok' => $snapshot['db_ok'],
                    'db_latency_ms' => $snapshot['db_latency_ms'],
                    'cache_ok' => $snapshot['cache_ok'],
                    'cache_latency_ms' => $snapshot['cache_latency_ms'],
                    'storage_ok' => $snapshot['storage_ok'],
                    'pending_jobs' => $snapshot['pending_jobs'],
                    'failed_jobs' => $snapshot['failed_jobs'],
                    'disk_free_gb' => $snapshot['disk_free_gb'],
                    'disk_used_pct' => $snapshot['disk_used_pct'],
                    'memory_usage_mb' => $snapshot['memory_usage_mb'],
                    'errors_last_hour' => $snapshot['errors_last_hour'],
                    'details' => json_encode($snapshot['details']),
                    'checked_at' => $snapshot['checked_at'],
                ]);

                // Keep last 30 days of SLA snapshots cleanly bounded
                DB::table('system_health_snapshots')
                    ->where('checked_at', '<', now()->subDays(30))
                    ->delete();
            } catch (\Throwable $e) {
                // Fail-safe
            }
        }

        // Real-time Incident Email Alert whenever SLA health status degrades or goes down
        if ($persist && in_array($snapshot['status'], ['down', 'degraded'], true)) {
            ItReportAndAlertService::sendIncidentAlert(
                'sla_health_' . $snapshot['status'],
                $snapshot['status'] === 'down' ? 'critical' : 'high',
                $snapshot['status'] === 'down'
                    ? 'Layanan Sistem DOWN (Database / Storage Bermasalah)'
                    : 'Kesehatan Sistem Menurun (SLA Degraded)',
                [
                    'Status SLA' => strtoupper($snapshot['status']),
                    'Database OK' => $snapshot['db_ok'] ? 'YA (' . $snapshot['db_latency_ms'] . ' ms)' : 'GAGAL: ' . ($snapshot['details']['db_error'] ?? '-'),
                    'Cache OK' => $snapshot['cache_ok'] ? 'YA (' . $snapshot['cache_latency_ms'] . ' ms)' : 'GAGAL: ' . ($snapshot['details']['cache_error'] ?? '-'),
                    'Storage Writable' => $snapshot['storage_ok'] ? 'YA' : 'TIDAK',
                    'Disk Terpakai' => ($snapshot['disk_used_pct'] ?? '-') . '% (Sisa ' . ($snapshot['disk_free_gb'] ?? '-') . ' GB)',
                    'Failed Jobs' => $snapshot['failed_jobs'],
                    'Error 1 Jam Terakhir' => $snapshot['errors_last_hour'],
                ],
                'sla_health_' . $snapshot['status']
            );
        }

        return $snapshot;
    }

    /**
     * Compute SLA uptime percentages, averages, and recent timeline bars.
     */
    public static function getSlaSummary(): array
    {
        $summary = [
            'uptime_24h' => 100.0,
            'uptime_30d' => 100.0,
            'avg_db_latency_24h' => 0.0,
            'checks_24h' => 0,
            'checks_30d' => 0,
            'incidents_24h' => 0,
            'latest' => null,
            'timeline' => [],
        ];

        try {
            if (!Schema::hasTable('system_health_snapshots')) {
                return $summary;
            }

            $since24h = now()->subHours(24);
            $since30d = now()->subDays(30);

            $checks24h = DB::table('system_health_snapshots')->where('checked_at', '>=', $since24h)->count();
            if ($checks24h > 0) {
                $ok24h = DB::table('system_health_snapshots')
                    ->where('checked_at', '>=', $since24h)
                    ->whereIn('status', ['healthy', 'degraded'])
                    ->count();
                $summary['uptime_24h'] = round(($ok24h / $checks24h) * 100, 2);
                $summary['avg_db_latency_24h'] = round((float) DB::table('system_health_snapshots')->where('checked_at', '>=', $since24h)->avg('db_latency_ms'), 2);
                $summary['checks_24h'] = $checks24h;
                $summary['incidents_24h'] = DB::table('system_health_snapshots')
                    ->where('checked_at', '>=', $since24h)
                    ->where('status', '!=', 'healthy')
                    ->count();
            }

            $checks30d = DB::table('system_health_snapshots')->where('checked_at', '>=', $since30d)->count();
            if ($checks30d > 0) {
                $ok30d = DB::table('system_health_snapshots')
                    ->where('checked_at', '>=', $since30d)
                    ->whereIn('status', ['healthy', 'degraded'])
                    ->count();
                $summary['uptime_30d'] = round(($ok30d / $checks30d) * 100, 2);
                $summary['checks_30d'] = $checks30d;
            }

            $summary['latest'] = DB::table('system_health_snapshots')->orderByDesc('id')->first();
            $summary['timeline'] = DB::table('system_health_snapshots')
                ->orderByDesc('id')
                ->limit(40)
                ->get()
                ->reverse()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            // Fail-safe
        }

        return $summary;
    }
}
