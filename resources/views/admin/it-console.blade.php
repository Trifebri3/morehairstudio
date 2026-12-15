@extends('layouts.admin')

@section('page_title')
    @switch($activeSection ?? 'overview')
        @case('eticket') Sandbox E-Ticket QR (WA + Email) @break
        @case('whatsapp') Sandbox WhatsApp ({{ $lockedWaDisplay }}) @break
        @case('system') Kesehatan Sistem, SLA & Auto-Backup @break
        @case('security') Log Keamanan & Deteksi Serangan @break
        @case('activity') Log Aktivitas Sistem @break
        @case('telemetry') Pola & Telemetri Customer @break
        @case('smtp') Sandbox Email & SMTP @break
        @case('logs') Log Aplikasi (Laravel) @break
        @default Dashboard Teknis IT
    @endswitch
@endsection

@section('content')
<style>
    /* Self-contained IT Console styling so it renders crisply even without rebuilding Vite on server */
    #it-console-root { color: #0f172a; }
    .it-hero {
        background: linear-gradient(135deg, #0b1220 0%, #111c33 55%, #0f172a 100%);
        border: 1px solid #1e293b;
        border-radius: 16px;
        padding: 22px 24px;
        color: #f8fafc;
        position: relative;
        overflow: hidden;
    }
    .it-hero::after {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 220px; height: 220px;
        background: radial-gradient(circle, rgba(16, 185, 129, 0.16), transparent 70%);
        pointer-events: none;
    }
    .it-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 600;
    }
    .it-badge-emerald { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.35); }
    .it-badge-amber   { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.35); }
    .it-badge-sky     { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border: 1px solid rgba(125, 211, 252, 0.3); }
    .it-badge-rose    { background: rgba(244, 63, 94, 0.15);  color: #fda4af; border: 1px solid rgba(253, 164, 175, 0.35); }
    .it-badge-light-ok   { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .it-badge-light-warn { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
    .it-badge-light-err  { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
    .it-badge-light-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
    .it-sla-bar { display: flex; align-items: flex-end; gap: 3px; height: 28px; }
    .it-sla-tick { flex: 1; min-width: 5px; height: 100%; border-radius: 3px; transition: opacity 0.15s ease; }
    .it-sla-tick:hover { opacity: 0.75; }

    .it-tabs {
        display: flex; flex-wrap: wrap; gap: 8px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 12px;
    }
    .it-tab-btn {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 8px 14px; border-radius: 10px;
        font-size: 13px; font-weight: 600;
        border: 1px solid #e2e8f0; background: #ffffff; color: #475569;
        cursor: pointer; transition: all 0.15s ease;
    }
    .it-tab-btn:hover { background: #f8fafc; color: #0f172a; border-color: #cbd5e1; }
    .it-tab-btn.active {
        background: #0f172a; color: #f8fafc; border-color: #0f172a;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.14);
    }

    .it-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .it-card-title {
        font-size: 15px; font-weight: 700;
        color: #0f172a; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
        margin-bottom: 14px;
    }
    .it-grid-2 { display: grid; grid-template-columns: 1fr; gap: 20px; }
    .it-grid-3 { display: grid; grid-template-columns: 1fr; gap: 16px; }
    .it-grid-4 { display: grid; grid-template-columns: 1fr; gap: 14px; }
    @media (min-width: 640px) {
        .it-grid-4 { grid-template-columns: repeat(2, 1fr); }
        .it-grid-3 { grid-template-columns: repeat(2, 1fr); }
    }
    @media (min-width: 1024px) {
        .it-grid-2 { grid-template-columns: 1.05fr 0.95fr; }
        .it-grid-3 { grid-template-columns: repeat(3, 1fr); }
        .it-grid-4 { grid-template-columns: repeat(4, 1fr); }
    }

    .it-lock-banner {
        background: linear-gradient(90deg, #ecfdf5 0%, #f0fdf4 100%);
        border: 1.5px dashed #10b981;
        border-radius: 14px;
        padding: 14px 18px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .it-label {
        display: block; font-size: 12px; font-weight: 600;
        color: #334155; margin-bottom: 6px;
    }
    .it-input, .it-select, .it-textarea {
        width: 100%; padding: 10px 12px; border-radius: 10px;
        border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
        font-size: 13.5px; outline: none; transition: border-color 0.15s ease;
    }
    .it-input:focus, .it-select:focus, .it-textarea:focus { border-color: #0f172a; }
    .it-input[readonly] { background: #f1f5f9; color: #334155; cursor: not-allowed; font-weight: 600; }

    .it-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        padding: 10px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;
        cursor: pointer; border: none; transition: all 0.15s ease;
    }
    .it-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .it-btn-primary { background: #0f172a; color: #ffffff; }
    .it-btn-primary:hover:not(:disabled) { background: #1e293b; }
    .it-btn-emerald { background: #059669; color: #ffffff; }
    .it-btn-emerald:hover:not(:disabled) { background: #047857; }
    .it-btn-outline { background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; }
    .it-btn-outline:hover:not(:disabled) { background: #f8fafc; border-color: #94a3b8; }

    .it-terminal {
        background: #0b1120;
        color: #e2e8f0;
        border: 1px solid #1e293b;
        border-radius: 12px;
        padding: 16px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 12px;
        line-height: 1.55;
        overflow-x: auto;
        max-height: 440px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .it-kv {
        display: flex; justify-content: space-between; align-items: center;
        padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; gap: 10px;
    }
    .it-kv:last-child { border-bottom: none; }
    .it-kv-k { color: #64748b; font-weight: 500; }
    .it-kv-v { color: #0f172a; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; }

    .it-stat-box {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .it-action-card {
        display: flex; flex-direction: column; justify-content: space-between; gap: 10px;
        padding: 18px; border-radius: 14px; border: 1px solid #e2e8f0; background: #ffffff;
        text-decoration: none; color: inherit; transition: all 0.15s ease; text-align: left; cursor: pointer;
    }
    .it-action-card:hover {
        border-color: #94a3b8; box-shadow: 0 6px 16px -6px rgba(15, 23, 42, 0.1); transform: translateY(-1px);
    }
    .it-dot { width: 8px; height: 8px; border-radius: 999px; display: inline-block; }
    .it-dot-green { background: #10b981; box-shadow: 0 0 8px rgba(16,185,129,0.7); }

    .it-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .it-table th {
        text-align: left; padding: 10px 12px; font-size: 12px; font-weight: 600;
        color: #64748b; border-bottom: 1px solid #e2e8f0; background: #f8fafc;
    }
    .it-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
</style>

<div id="it-console-root" class="space-y-6 pb-10" x-data="itConsoleApp()" x-init="initActiveSection()">

    <!-- IT Workspace Hero Banner -->
    <div class="it-hero">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="it-badge it-badge-emerald">
                        <span class="it-dot it-dot-green"></span>
                        Pengujian Terisolasi (0 Data Real)
                    </span>
                    <span class="it-badge it-badge-amber">
                        Target WA Terkunci: {{ $lockedWaDisplay }}
                    </span>
                    <span class="it-badge it-badge-sky">
                        Khusus Teknis IT
                    </span>
                </div>
                <h2 class="text-xl md:text-2xl font-bold" style="color:#ffffff;margin-top:4px;">
                    Pusat Konfigurasi &amp; Pengujian Teknis IT
                </h2>
                <p style="font-size:13px;color:#cbd5e1;max-width:680px;line-height:1.55;">
                    Area khusus untuk pengecekan server, pengujian WhatsApp, SMTP, dan konfigurasi teknis. Seluruh pengujian di sandbox <strong>tidak menyimpan data ke tabel operasional</strong> sehingga data reservasi dan pelanggan tetap bersih.
                </p>
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;font-size:12px;color:#cbd5e1;font-variant-numeric:tabular-nums;">
                <div>PHP {{ $systemInfo['php_version'] }} &bull; Laravel {{ $systemInfo['laravel_version'] }}</div>
                <div>Lingkungan: <strong style="color:#38bdf8;">{{ strtoupper($systemInfo['app_env']) }}</strong> &bull; Debug: <strong style="color:{{ $systemInfo['app_debug'] ? '#fbbf24' : '#34d399' }};">{{ $systemInfo['app_debug'] ? 'Aktif' : 'Mati' }}</strong></div>
                <div style="color:#94a3b8;">Pintasan: Ctrl + Shift + Alt + I</div>
            </div>
        </div>
    </div>

    <!-- Quick Section Switcher -->
    <div class="it-tabs">
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'overview' }" @click="switchTab('overview')">
            <span>Ringkasan IT</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'system' }" @click="switchTab('system')">
            <span>Kesehatan, SLA &amp; Auto-Backup</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'security' }" @click="switchTab('security')">
            <span>Log Keamanan &amp; Serangan</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'activity' }" @click="switchTab('activity')">
            <span>Log Aktivitas</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'telemetry' }" @click="switchTab('telemetry')">
            <span>Pola &amp; Telemetri Customer</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'eticket' }" @click="switchTab('eticket')">
            <span>Sandbox E-Ticket QR</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'whatsapp' }" @click="switchTab('whatsapp')">
            <span>Sandbox WA ({{ $lockedWaDisplay }})</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'smtp' }" @click="switchTab('smtp')">
            <span>Sandbox SMTP</span>
        </button>
        <button type="button" class="it-tab-btn" :class="{ 'active': tab === 'logs' }" @click="switchTab('logs')">
            <span>Log Aplikasi</span>
        </button>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 0: RINGKASAN DASHBOARD TEKNIS IT                        -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'overview'" class="space-y-6">
        <!-- Row 1: SLA, Security, Auto-Backup, Activity KPIs -->
        <div class="it-grid-4">
            <div class="it-stat-box cursor-pointer" @click="switchTab('system')">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">SLA &amp; Uptime (24 Jam)</span>
                    <span class="it-badge {{ ($slaSummary['uptime_24h'] ?? 100) >= 99 ? 'it-badge-light-ok' : 'it-badge-light-warn' }}">
                        {{ ($slaSummary['uptime_24h'] ?? 100) >= 99 ? 'Sehat' : 'Perlu Cek' }}
                    </span>
                </div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($slaSummary['uptime_24h'] ?? 100, 2) }}%</div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums">30 Hari: {{ number_format($slaSummary['uptime_30d'] ?? 100, 2) }}% &bull; DB {{ $slaSummary['avg_db_latency_24h'] ?? 0 }} ms</div>
            </div>

            <div class="it-stat-box cursor-pointer" @click="switchTab('security')">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Keamanan &amp; Serangan (24 Jam)</span>
                    <span class="it-badge {{ ($securitySummary['critical_high_24h'] ?? 0) === 0 ? 'it-badge-light-ok' : 'it-badge-light-err' }}">
                        {{ ($securitySummary['critical_high_24h'] ?? 0) === 0 ? 'Aman' : ($securitySummary['critical_high_24h'] . ' Tinggi/Kritis') }}
                    </span>
                </div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ $securitySummary['total_24h'] ?? 0 }} Insiden</div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums">Serangan: {{ $securitySummary['attack_probes_24h'] ?? 0 }} &bull; Login Gagal: {{ $securitySummary['failed_logins_24h'] ?? 0 }}</div>
            </div>

            <div class="it-stat-box cursor-pointer" @click="switchTab('system')">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Auto-Backup Database</span>
                    <span class="it-badge it-badge-light-ok">Aktif 02:00</span>
                </div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ $backupSummary['total_files'] ?? 0 }} File</div>
                <div class="text-xs text-slate-500 mt-1 truncate">
                    Total {{ $backupSummary['total_size_formatted'] ?? '0 B' }} &bull; Retensi 7 Hari
                </div>
            </div>

            <div class="it-stat-box cursor-pointer" @click="switchTab('activity')">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Log Aktivitas (24 Jam)</span>
                    <span class="it-badge it-badge-light-info">Terekam</span>
                </div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ $activitySummary['total_24h'] ?? 0 }} Aksi</div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums">Login: {{ $activitySummary['logins_24h'] ?? 0 }} &bull; Total Log: {{ $activitySummary['total_all'] ?? 0 }}</div>
            </div>
        </div>

        <!-- Row 2: Runtime & Integrations Status -->
        <div class="it-grid-4">
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Server &amp; Runtime</div>
                <div class="text-base font-bold text-slate-900 mt-1 tabular-nums">PHP {{ $systemInfo['php_version'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Laravel {{ $systemInfo['laravel_version'] }} &bull; Mem {{ $systemInfo['memory_usage_mb'] }} MB</div>
            </div>

            <div class="it-stat-box">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Gateway WhatsApp</span>
                    <span class="it-badge {{ $waInfo['active_configured'] ? 'it-badge-light-ok' : 'it-badge-light-err' }}">
                        {{ $waInfo['active_configured'] ? 'Siap' : 'Belum Diatur' }}
                    </span>
                </div>
                <div class="text-base font-bold text-slate-900 mt-1">{{ strtoupper($waInfo['active_provider']) }}</div>
                <div class="text-xs text-slate-500 mt-1">Uji terkunci ke {{ $lockedWaDisplay }}</div>
            </div>

            <div class="it-stat-box">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Gateway Email (SMTP)</span>
                    <span class="it-badge {{ $smtpInfo['host'] !== '-' ? 'it-badge-light-ok' : 'it-badge-light-err' }}">
                        {{ $smtpInfo['host'] !== '-' ? 'Terpasang' : 'Belum Diatur' }}
                    </span>
                </div>
                <div class="text-sm font-bold text-slate-900 mt-1.5 truncate" title="{{ $smtpInfo['host'] }}">{{ $smtpInfo['host'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Port {{ $smtpInfo['port'] }} ({{ strtoupper($smtpInfo['encryption']) }})</div>
            </div>

            <div class="it-stat-box">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500">Meta Pixel &amp; Storage</span>
                    <span class="it-badge {{ $metaPixelReady ? 'it-badge-light-ok' : 'it-badge-light-err' }}">
                        {{ $metaPixelReady ? 'Aktif' : 'Belum Ada' }}
                    </span>
                </div>
                <div class="text-sm font-bold text-slate-900 mt-1.5 tabular-nums">Pixel 1525253959423535</div>
                <div class="text-xs text-slate-500 mt-1">Storage Link: {{ $storageLinked ? 'Terhubung' : 'Belum Link' }}</div>
            </div>
        </div>

        <!-- Quick Access Cards to IT Modules -->
        <div class="it-grid-3">
            <button type="button" class="it-action-card" @click="switchTab('security')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-rose-50 text-rose-700 border border-rose-100 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Log Keamanan &amp; Deteksi Serangan</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pantau percobaan SQL Injection, XSS, pemindaian file sensitif, login gagal/brute-force, 403/429, dan error server 500.</p>
                </div>
                <span class="text-xs font-semibold text-rose-700">Buka Log Keamanan &rarr;</span>
            </button>

            <button type="button" class="it-action-card" @click="switchTab('activity')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-50 text-[#0A3D91] border border-blue-100 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Log Aktivitas Sistem</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Audit lengkap seluruh login, logout, perubahan data admin/cabang, backup, dan impersonation lengkap dengan IP.</p>
                </div>
                <span class="text-xs font-semibold text-[#0A3D91]">Buka Log Aktivitas &rarr;</span>
            </button>

            <button type="button" class="it-action-card" @click="switchTab('system')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Monitoring Kesehatan, SLA &amp; Auto-Backup</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Cek uptime SLA, grafik status berkala, latensi database, antrean queue, dan kontrol auto-backup harian.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Buka SLA &amp; Backup &rarr;</span>
            </button>

            <button type="button" class="it-action-card" @click="switchTab('eticket')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Sandbox E-Ticket QR (WA + Email)</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Uji kirim E-Ticket QR Booking lengkap (+ PDF in-memory) ke WhatsApp {{ $lockedWaDisplay }} &amp; Email tanpa menulis ke DB.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Uji E-Ticket QR &rarr;</span>
            </button>

            <button type="button" class="it-action-card" @click="switchTab('whatsapp')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-teal-50 text-teal-700 border border-teal-100 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Sandbox WhatsApp ({{ $lockedWaDisplay }})</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Uji koneksi device, kirim pesan ping, atau simulasi notifikasi booking secara terisolasi hanya ke nomor IT.</p>
                </div>
                <span class="text-xs font-semibold text-teal-700">Buka Sandbox WhatsApp &rarr;</span>
            </button>

            <button type="button" class="it-action-card" @click="switchTab('logs')">
                <div>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">Log Aplikasi (laravel.log)</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pantau catatan error dan aktivitas sistem terakhir secara langsung (mode baca saja) tanpa perlu SSH.</p>
                </div>
                <span class="text-xs font-semibold text-slate-700">Lihat Log Aplikasi &rarr;</span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 0B: SANDBOX E-TICKET QR BOOKING (WHATSAPP + EMAIL)      -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'eticket'" style="display:none;" class="space-y-6">
        <div class="it-lock-banner">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:10px;background:#059669;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg style="width:20px;height:20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#065f46;">
                        Pengujian E-Ticket QR Booking — 0 Write ke Database &amp; 0 File ke Disk
                    </div>
                    <div style="font-size:12.5px;color:#047857;">
                        Menghasilkan E-Ticket, QR Code, dan PDF <strong>secara penuh di memori (RAM)</strong> menggunakan data dummy. WhatsApp terkunci ke <strong>{{ $lockedWaDisplay }}</strong> dan Email dikirim ke alamat uji pilihan Anda tanpa menyimpan baris apa pun ke database.
                    </div>
                </div>
            </div>
        </div>

        <div class="it-grid-2">
            <!-- Left: Form E-Ticket Sandbox -->
            <div class="it-card space-y-4">
                <div class="it-card-title">
                    <span>Parameter Uji E-Ticket QR</span>
                    <span class="it-badge it-badge-light-ok">0 DB Writes</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="it-label">Saluran Pengiriman</label>
                        <select class="it-select" x-model="eticketForm.channels">
                            <option value="both">WhatsApp + Email Sekaligus</option>
                            <option value="whatsapp">WhatsApp Saja ({{ $lockedWaDisplay }})</option>
                            <option value="email">Email Saja</option>
                        </select>
                    </div>
                    <div>
                        <label class="it-label">Gateway WhatsApp</label>
                        <select class="it-select" x-model="eticketForm.wa_provider" :disabled="eticketForm.channels === 'email'">
                            <option value="auto">Otomatis ({{ strtoupper($waInfo['active_provider']) }})</option>
                            <option value="fonnte">Paksa Fonnte API</option>
                            <option value="cloud_api">Paksa Meta Cloud API</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="it-label">Target WA Pelanggan (Terkunci Server)</label>
                        <input type="text" class="it-input" value="{{ $lockedWaDisplay }} — Terkunci" readonly>
                    </div>
                    <div>
                        <label class="it-label">Target Email Pelanggan (Uji Coba)</label>
                        <input type="email" class="it-input" x-model="eticketForm.to_email" :disabled="eticketForm.channels === 'whatsapp'" placeholder="email-anda@gmail.com">
                    </div>
                </div>

                <!-- Target Capster / Hair Stylist (Langsung Terlihat & Bisa Diinput) -->
                <div style="padding:12px 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:12.5px;font-weight:700;color:#1e3a8a;">
                            <input type="checkbox" x-model="eticketForm.include_stylist_alert" style="width:16px;height:16px;accent-color:#0A3D91;">
                            <span>Kirim Pemberitahuan ke Capster / Hair Stylist (WA + Email)</span>
                        </label>
                        <span class="text-[11px] font-semibold text-blue-700">Bisa Diinput Bebas</span>
                    </div>
                    <div x-show="eticketForm.include_stylist_alert" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="it-label" style="color:#1e3a8a;">Nomor WA Capster / Hair Stylist</label>
                            <input type="text" class="it-input" style="background:#ffffff;" x-model="eticketForm.stylist_phone" :disabled="eticketForm.channels === 'email'" placeholder="Masukkan no. WA capster, cth: 0812xxxx">
                            <p class="text-[11px] text-blue-800/75 mt-1">Kosong = otomatis kirim ke {{ $lockedWaDisplay }}</p>
                        </div>
                        <div>
                            <label class="it-label" style="color:#1e3a8a;">Email Capster / Hair Stylist (Opsional)</label>
                            <input type="email" class="it-input" style="background:#ffffff;" x-model="eticketForm.stylist_email" :disabled="eticketForm.channels === 'whatsapp'" placeholder="capster@gmail.com (kosong = sama dgn pelanggan)">
                        </div>
                    </div>
                </div>

                <div style="border-top:1px solid #f1f5f9;padding-top:12px;">
                    <div class="text-xs font-semibold text-slate-500 mb-3">Data Dummy Reservasi (Tidak Disimpan ke Database)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="it-label">Nama Pelanggan (Dummy)</label>
                            <input type="text" class="it-input" x-model="eticketForm.customer_name">
                        </div>
                        <div>
                            <label class="it-label">Cabang Studio (Dummy)</label>
                            <input type="text" class="it-input" x-model="eticketForm.outlet_name">
                        </div>
                        <div>
                            <label class="it-label">Layanan (Dummy)</label>
                            <input type="text" class="it-input" x-model="eticketForm.service_name">
                        </div>
                        <div>
                            <label class="it-label">Hair Artist / Stylist (Dummy)</label>
                            <input type="text" class="it-input" x-model="eticketForm.stylist_name">
                        </div>
                        <div>
                            <label class="it-label">Tanggal Sesi</label>
                            <input type="date" class="it-input" x-model="eticketForm.booking_date">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="it-label">Jam</label>
                                <input type="time" class="it-input" x-model="eticketForm.booking_time">
                            </div>
                            <div>
                                <label class="it-label">Harga (Rp)</label>
                                <input type="number" class="it-input" x-model="eticketForm.price" min="0" step="5000">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 pt-1">
                    <label style="display:flex;align-items:center;gap:10px;padding:9px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;cursor:pointer;font-size:12.5px;color:#334155;">
                        <input type="checkbox" x-model="eticketForm.attach_pdf" style="width:16px;height:16px;accent-color:#0f172a;">
                        <span><strong>Lampirkan E-Ticket PDF</strong> pada Email Pelanggan (dibuat di memori RAM, 0 file disimpan di server).</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;padding:9px 12px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;cursor:pointer;font-size:12.5px;color:#92400e;">
                        <input type="checkbox" x-model="eticketForm.dry_run" style="width:16px;height:16px;accent-color:#d97706;">
                        <span><strong>Mode Simulasi (Dry-Run)</strong> — Bangun QR &amp; PDF lalu tampilkan preview tanpa mengirim pesan.</span>
                    </label>
                </div>

                <button type="button" class="it-btn it-btn-emerald" style="width:100%;" @click="sendEticketTest()" :disabled="eticketLoading">
                    <span x-text="eticketLoading ? 'Memproses E-Ticket QR...' : (eticketForm.dry_run ? 'Jalankan Simulasi E-Ticket QR' : 'Kirim Uji E-Ticket QR Sekarang')"></span>
                </button>
            </div>

            <!-- Right: Live Visual Preview + Dual Channel Delivery Result -->
            <div class="it-card space-y-4">
                <div class="it-card-title">
                    <span>Preview &amp; Hasil Pengiriman E-Ticket</span>
                    <template x-if="eticketResult">
                        <span class="it-badge" :class="eticketResult.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="eticketResult.success ? 'Berhasil' : 'Ada Kendala'"></span>
                    </template>
                </div>

                <template x-if="!eticketResult">
                    <div class="it-terminal" style="color:#94a3b8;">
// Siap menguji alur E-Ticket QR Booking secara terisolasi.
// - WhatsApp: terkunci ke {{ $lockedWaDisplay }} (QR Code + detail reservasi)
// - Email: HTML E-Ticket QR + lampiran PDF in-memory
// - Database writes: 0 | Disk files written: 0
                    </div>
                </template>

                <template x-if="eticketResult">
                    <div class="space-y-4">
                        <div style="padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;"
                             :style="eticketResult.success ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;'"
                             x-text="eticketResult.message">
                        </div>

                        <!-- Generated Dummy QR Preview -->
                        <template x-if="eticketResult.ticket_preview">
                            <div style="display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
                                <img :src="eticketResult.ticket_preview.qr_url" alt="QR Sandbox" style="width:86px;height:86px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;padding:4px;flex-shrink:0;">
                                <div class="min-w-0 text-xs space-y-1">
                                    <div class="font-bold text-slate-900 text-sm tabular-nums" x-text="eticketResult.ticket_preview.booking_code"></div>
                                    <div class="text-slate-600">Passcode: <strong class="tabular-nums" x-text="eticketResult.ticket_preview.passcode"></strong></div>
                                    <div class="text-slate-600 truncate" x-text="eticketResult.ticket_preview.customer_name + ' • ' + eticketResult.ticket_preview.service_name"></div>
                                    <div class="text-slate-500">
                                        PDF In-Memory: <strong x-text="eticketResult.ticket_preview.pdf_generated ? (eticketResult.ticket_preview.pdf_size_kb + ' KB') : 'Tidak dilampirkan'"></strong>
                                        &bull; DB Writes: <strong class="text-emerald-700">0</strong>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Side-by-side WA & Email Status -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-if="eticketResult.whatsapp">
                                <div class="it-stat-box" style="padding:12px 14px;">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-900">Saluran WhatsApp</span>
                                        <span class="it-badge" :class="eticketResult.whatsapp.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="eticketResult.whatsapp.success ? 'OK' : 'Gagal'"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed" x-text="eticketResult.whatsapp.message"></p>
                                    <div class="text-[11px] text-slate-400 mt-1.5 tabular-nums" x-text="(eticketResult.whatsapp.provider || '-') + ' • ' + (eticketResult.whatsapp.latency_ms ?? 0) + ' ms'"></div>
                                </div>
                            </template>

                            <template x-if="eticketResult.email">
                                <div class="it-stat-box" style="padding:12px 14px;">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-900">Email E-Ticket Pelanggan</span>
                                        <span class="it-badge" :class="eticketResult.email.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="eticketResult.email.success ? 'OK' : 'Gagal'"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed" x-text="eticketResult.email.message"></p>
                                    <div class="text-[11px] text-slate-400 mt-1.5 tabular-nums" x-text="(eticketResult.email.to_email || '-') + ' • ' + (eticketResult.email.latency_ms ?? 0) + ' ms'"></div>
                                </div>
                            </template>

                            <template x-if="eticketResult.stylist_whatsapp">
                                <div class="it-stat-box" style="padding:12px 14px;">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-900">WA Capster / Hair Stylist</span>
                                        <span class="it-badge" :class="eticketResult.stylist_whatsapp.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="eticketResult.stylist_whatsapp.success ? 'OK' : 'Gagal'"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed" x-text="eticketResult.stylist_whatsapp.message"></p>
                                    <div class="text-[11px] text-slate-400 mt-1.5 tabular-nums" x-text="(eticketResult.stylist_whatsapp.target || '-') + ' • ' + (eticketResult.stylist_whatsapp.provider || '-') + ' • ' + (eticketResult.stylist_whatsapp.latency_ms ?? 0) + ' ms'"></div>
                                </div>
                            </template>

                            <template x-if="eticketResult.stylist_email">
                                <div class="it-stat-box" style="padding:12px 14px;">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-900">Email Capster / Hair Stylist</span>
                                        <span class="it-badge" :class="eticketResult.stylist_email.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="eticketResult.stylist_email.success ? 'OK' : 'Gagal'"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed" x-text="eticketResult.stylist_email.message"></p>
                                    <div class="text-[11px] text-slate-400 mt-1.5 tabular-nums" x-text="(eticketResult.stylist_email.to_email || '-') + ' • ' + (eticketResult.stylist_email.latency_ms ?? 0) + ' ms'"></div>
                                </div>
                            </template>
                        </div>

                        <div class="it-terminal" x-text="JSON.stringify(eticketResult, null, 2)"></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 1: WHATSAPP ISOLATED SANDBOX (LOCKED TO 082129711623)   -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'whatsapp'" style="display:none;" class="space-y-6">

        <!-- Hard-Locked Target Notice -->
        <div class="it-lock-banner">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:10px;background:#059669;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg style="width:20px;height:20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#065f46;">
                        Nomor Tujuan Terkunci Permanen di Server
                    </div>
                    <div style="font-size:12.5px;color:#047857;">
                        Seluruh uji kirim WhatsApp di halaman ini <strong>hanya dikirim ke {{ $lockedWaDisplay }}</strong> ({{ $lockedWaE164 }}). Pelanggan real tidak mungkin terkirim dan <strong>0 data disimpan ke tabel riwayat WhatsApp</strong>.
                    </div>
                </div>
            </div>
            <button type="button" class="it-btn it-btn-outline" @click="probeWhatsApp()" :disabled="waLoading">
                <span x-text="waProbing ? 'Memeriksa...' : 'Cek Koneksi Device'"></span>
            </button>
        </div>

        <div class="it-grid-2">
            <!-- Left: Sandbox Test Controls -->
            <div class="it-card space-y-4">
                <div class="it-card-title">
                    <span>Uji Kirim WhatsApp Terisolasi</span>
                    <span class="it-badge {{ $waInfo['active_configured'] ? 'it-badge-light-ok' : 'it-badge-light-err' }}">
                        {{ $waInfo['active_configured'] ? 'Aktif: ' . strtoupper($waInfo['active_provider']) : 'Belum Dikonfigurasi' }}
                    </span>
                </div>

                <!-- Read-only Config Overview -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
                    <div class="it-kv">
                        <span class="it-kv-k">Status Saluran WhatsApp</span>
                        <span class="it-kv-v" style="color:{{ $waInfo['global_enabled'] ? '#059669' : '#dc2626' }};">
                            {{ $waInfo['global_enabled'] ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="it-kv">
                        <span class="it-kv-k">Provider Aktif</span>
                        <span class="it-kv-v">{{ strtoupper($waInfo['active_provider']) }} ({{ $waInfo['active_source'] }})</span>
                    </div>
                    <div class="it-kv">
                        <span class="it-kv-k">Token Fonnte</span>
                        <span class="it-kv-v">{{ $waInfo['fonnte_token_masked'] }}</span>
                    </div>
                    <div class="it-kv">
                        <span class="it-kv-k">Meta Cloud API</span>
                        <span class="it-kv-v">{{ $waInfo['cloud_ready'] ? ('ID: ' . $waInfo['cloud_phone_id'] . ' (' . $waInfo['cloud_version'] . ')') : 'Belum Diatur' }}</span>
                    </div>
                </div>

                <!-- Locked Number Display -->
                <div>
                    <label class="it-label">Nomor Tujuan Pengujian (Terkunci di Server)</label>
                    <input type="text" class="it-input" value="{{ $lockedWaDisplay }} ({{ $lockedWaE164 }}) — Terkunci" readonly>
                </div>

                <!-- Scenario & Provider -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="it-label">Jenis Pengujian</label>
                        <select class="it-select" x-model="waForm.mode">
                            <option value="ping">Ping Koneksi (Pesan Cepat)</option>
                            <option value="custom">Pesan Kustom</option>
                            <option value="booking_created">Simulasi: Reservasi Dibuat (Dummy)</option>
                            <option value="booking_confirmed">Simulasi: Reservasi Dikonfirmasi (Dummy)</option>
                            <option value="booking_rescheduled">Simulasi: Jadwal Diubah (Dummy)</option>
                            <option value="booking_cancelled">Simulasi: Reservasi Dibatalkan (Dummy)</option>
                            <option value="booking_completed">Simulasi: Sesi Selesai (Dummy)</option>
                            <option value="qr_media">Uji Kirim Gambar QR (Dummy)</option>
                        </select>
                    </div>
                    <div>
                        <label class="it-label">Gateway Pengirim</label>
                        <select class="it-select" x-model="waForm.provider">
                            <option value="auto">Otomatis ({{ strtoupper($waInfo['active_provider']) }})</option>
                            <option value="fonnte">Paksa Fonnte API</option>
                            <option value="cloud_api">Paksa Meta Cloud API</option>
                        </select>
                    </div>
                </div>

                <!-- Custom Message Input -->
                <div x-show="waForm.mode === 'custom'" style="display:none;">
                    <label class="it-label">Isi Pesan Uji Coba</label>
                    <textarea rows="4" class="it-textarea" x-model="waForm.custom_message" placeholder="Tulis pesan uji coba teknis di sini..."></textarea>
                </div>

                <!-- Dry Run Checkbox -->
                <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;cursor:pointer;font-size:12.5px;color:#92400e;">
                    <input type="checkbox" x-model="waForm.dry_run" style="width:16px;height:16px;accent-color:#d97706;">
                    <span><strong>Mode Simulasi (Dry-Run)</strong> — Lihat isi data yang akan dikirim tanpa benar-benar mengirim ke WhatsApp.</span>
                </label>

                <button type="button" class="it-btn it-btn-emerald" style="width:100%;" @click="sendWhatsAppTest()" :disabled="waLoading">
                    <span x-text="waLoading ? 'Mengirim...' : (waForm.dry_run ? 'Tampilkan Simulasi Payload' : 'Kirim Pesan Uji ke {{ $lockedWaDisplay }}')"></span>
                </button>
            </div>

            <!-- Right: Live Raw HTTP / JSON Response Inspector -->
            <div class="it-card space-y-4">
                <div class="it-card-title">
                    <span>Hasil &amp; Respons Server</span>
                    <template x-if="waResult">
                        <span class="it-badge" :class="waResult.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="waResult.success ? 'Berhasil • ' + (waResult.latency_ms ?? 0) + ' ms' : 'Gagal • ' + (waResult.latency_ms ?? 0) + ' ms'"></span>
                    </template>
                </div>

                <template x-if="!waResult">
                    <div class="it-terminal" style="color:#94a3b8;">
// Siap menjalankan pengujian terisolasi.
// Klik "Cek Koneksi Device" atau "Kirim Pesan Uji ke {{ $lockedWaDisplay }}".
// Nomor terkunci di server: {{ $lockedWaE164 }}
// Penulisan ke database produksi: 0
                    </div>
                </template>

                <template x-if="waResult">
                    <div class="space-y-3">
                        <div style="padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;"
                             :style="waResult.success ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;'"
                             x-text="waResult.message">
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-xs">
                            <div class="it-stat-box" style="padding:10px 12px;">
                                <div class="text-slate-500">HTTP Status</div>
                                <div class="font-bold text-slate-900 mt-0.5 tabular-nums" x-text="waResult.http_status ?? (waResult.dry_run ? 'DRY-RUN' : 'ERROR')"></div>
                            </div>
                            <div class="it-stat-box" style="padding:10px 12px;">
                                <div class="text-slate-500">Kecepatan</div>
                                <div class="font-bold text-slate-900 mt-0.5 tabular-nums" x-text="(waResult.latency_ms ?? 0) + ' ms'"></div>
                            </div>
                            <div class="it-stat-box" style="padding:10px 12px;">
                                <div class="text-slate-500">Data ke DB</div>
                                <div class="font-bold text-emerald-700 mt-0.5">0 (Terisolasi)</div>
                            </div>
                        </div>

                        <div class="it-terminal" x-text="JSON.stringify(waResult, null, 2)"></div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Session-Only History -->
        <div class="it-card">
            <div class="it-card-title">
                <span>Riwayat Pengujian Sesi Ini (Sementara di Browser, 0 DB)</span>
                <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;" @click="waHistory = []" x-show="waHistory.length > 0">
                    Bersihkan
                </button>
            </div>
            <template x-if="waHistory.length === 0">
                <p class="text-sm text-slate-500">Belum ada pengujian yang dijalankan pada sesi ini.</p>
            </template>
            <template x-if="waHistory.length > 0">
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="it-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Jenis Uji</th>
                                <th>Gateway</th>
                                <th>Nomor Tujuan</th>
                                <th>HTTP / Kecepatan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in waHistory" :key="idx">
                                <tr>
                                    <td class="text-slate-500 tabular-nums" x-text="item.time"></td>
                                    <td class="font-semibold text-slate-900" x-text="item.mode"></td>
                                    <td class="text-slate-700" x-text="item.provider"></td>
                                    <td class="tabular-nums text-slate-700">{{ $lockedWaDisplay }}</td>
                                    <td class="tabular-nums text-slate-700" x-text="(item.http_status ?? '-') + ' / ' + item.latency_ms + ' ms'"></td>
                                    <td>
                                        <span class="it-badge" :class="item.success ? 'it-badge-light-ok' : 'it-badge-light-err'" x-text="item.success ? 'Berhasil' : 'Gagal'"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 2: KESEHATAN SISTEM, SLA & AUTO-BACKUP                  -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'system'" style="display:none;" class="space-y-6">
        <!-- SLA Metrics Row -->
        <div class="it-grid-4">
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Uptime SLA (24 Jam)</div>
                <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums" x-text="(sla.uptime_24h ?? 100).toFixed(2) + '%'"></div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="(sla.checks_24h ?? 0) + ' pengecekan • ' + (sla.incidents_24h ?? 0) + ' gangguan'"></div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Uptime SLA (30 Hari)</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="(sla.uptime_30d ?? 100).toFixed(2) + '%'"></div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="'Total ' + (sla.checks_30d ?? 0) + ' snapshot SLA'"></div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Rata-rata Latensi DB</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="(sla.avg_db_latency_24h ?? 0) + ' ms'"></div>
                <div class="text-xs text-slate-500 mt-1">Target SLA: &lt; 100 ms</div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Ruang Disk &amp; Memori</div>
                <div class="text-lg font-bold text-slate-900 mt-1 tabular-nums">
                    {{ $systemInfo['disk_free_gb'] !== null ? $systemInfo['disk_free_gb'] . ' GB Bebas' : 'N/A' }}
                </div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums">Mem: {{ $systemInfo['memory_usage_mb'] }} MB / {{ $systemInfo['memory_limit'] }}</div>
            </div>
        </div>

        <!-- SLA Timeline & Live Probe -->
        <div class="it-card space-y-4">
            <div class="it-card-title">
                <div>
                    <span>Monitoring Kesehatan &amp; Timeline SLA (Probe Otomatis per 5 Menit)</span>
                    <p class="text-xs font-normal text-slate-500 mt-0.5">Hijau = Sehat, Kuning = Menurun (Degraded), Merah = Gangguan (Down)</p>
                </div>
                <button type="button" class="it-btn it-btn-primary" @click="probeSystem()" :disabled="sysLoading">
                    <span x-text="sysLoading ? 'Memeriksa...' : 'Cek Kesehatan & Catat SLA Sekarang'"></span>
                </button>
            </div>

            <!-- Visual SLA Bar -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;">
                <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                    <span>40 Pengecekan SLA Terakhir</span>
                    <span class="font-semibold text-slate-700" x-text="sla.timeline && sla.timeline.length ? 'Terakhir: ' + sla.timeline[sla.timeline.length - 1].checked_at : 'Belum ada snapshot — klik Cek Kesehatan'"></span>
                </div>
                <div class="it-sla-bar">
                    <template x-if="!sla.timeline || sla.timeline.length === 0">
                        <div class="text-xs text-slate-400">Belum ada riwayat pengecekan SLA.</div>
                    </template>
                    <template x-for="(pt, idx) in (sla.timeline || [])" :key="idx">
                        <div class="it-sla-tick"
                             :style="'background:' + (pt.status === 'healthy' ? '#10b981' : (pt.status === 'degraded' ? '#f59e0b' : '#ef4444'))"
                             :title="pt.checked_at + ' • Status: ' + pt.status + ' • DB: ' + pt.db_latency_ms + ' ms • Failed Jobs: ' + pt.failed_jobs">
                        </div>
                    </template>
                </div>
            </div>

            <template x-if="sysResult">
                <div class="it-terminal" x-text="JSON.stringify(sysResult.snapshot ?? sysResult, null, 2)"></div>
            </template>
        </div>

        <!-- Auto-Backup Monitoring & Control Panel -->
        <div class="it-card space-y-4">
            <div class="it-card-title">
                <div>
                    <span>Auto-Backup Database &amp; Retensi Otomatis</span>
                    <p class="text-xs font-normal text-slate-500 mt-0.5">Jadwal otomatis via Laravel Scheduler: <strong>Setiap Hari pukul 02:00 WIB</strong> (otomatis hapus backup lebih dari 7 hari).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="it-btn it-btn-emerald" @click="runBackupNow()" :disabled="backupLoading">
                        <span x-text="backupLoading ? 'Membuat Backup...' : 'Jalankan Backup Sekarang (Gzip)'"></span>
                    </button>
                    <a href="{{ route('admin.database-backup') }}" class="it-btn it-btn-outline">
                        Kelola &amp; Restore Backup &rarr;
                    </a>
                </div>
            </div>

            <template x-if="backupMessage">
                <div style="padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;"
                     :style="backupSuccess ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;'"
                     x-text="backupMessage">
                </div>
            </template>

            <div class="it-grid-3">
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Jadwal Auto-Backup</div>
                    <div class="text-sm font-bold text-slate-900 mt-1" x-text="backupSummary.schedule"></div>
                    <div class="text-xs text-emerald-700 mt-1" x-text="backupSummary.retention"></div>
                </div>
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Total File &amp; Ukuran</div>
                    <div class="text-sm font-bold text-slate-900 mt-1 tabular-nums" x-text="backupSummary.total_files + ' File (' + backupSummary.total_size_formatted + ')'"></div>
                    <div class="text-xs text-slate-500 mt-1">Folder: storage/app/backups</div>
                </div>
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Backup Terakhir</div>
                    <div class="text-sm font-bold text-slate-900 mt-1 truncate" x-text="backupSummary.last_backup ? backupSummary.last_backup.filename : 'Belum ada backup'"></div>
                    <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="backupSummary.last_backup ? (backupSummary.last_backup.created_at + ' • ' + backupSummary.last_backup.size_formatted) : 'Klik Jalankan Backup Sekarang'"></div>
                </div>
            </div>

            <div style="background:#0b1120;color:#cbd5e1;border-radius:10px;padding:12px 14px;font-size:12px;">
                <div style="color:#94a3b8;font-size:11px;margin-bottom:4px;">Pastikan Cron Server Production aktif agar Auto-Backup (02:00), Monitoring SLA (tiap 5 menit), WA T-20m &amp; Laporan Harian IT (21:30 WIB) berjalan otomatis:</div>
                <code>* * * * * cd /path/ke/morehairstudio &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code>
            </div>
        </div>

        <!-- Daily IT Email Report & Real-Time Incident Alert Panel -->
        <div class="it-card space-y-4">
            <div class="it-card-title">
                <div>
                    <span>Laporan Harian IT &amp; Alert Insiden Otomatis via Email</span>
                    <p class="text-xs font-normal text-slate-500 mt-0.5">
                        Penerima aktif: <strong>{{ $itAlertEmail }}</strong> &bull; Laporan menyeluruh otomatis setiap hari pukul <strong>21:30 WIB</strong> + notifikasi seketika saat terjadi insiden.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="it-btn it-btn-primary" @click="sendDailyReportNow()" :disabled="reportLoading">
                        <span x-text="reportLoading ? 'Mengirim Laporan...' : 'Kirim Laporan Harian Sekarang'"></span>
                    </button>
                    <button type="button" class="it-btn it-btn-outline" @click="sendIncidentTestNow()" :disabled="incidentTestLoading">
                        <span x-text="incidentTestLoading ? 'Mengirim Uji Alert...' : 'Uji Alert Insiden'"></span>
                    </button>
                </div>
            </div>

            <template x-if="reportMessage">
                <div style="padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;"
                     :style="reportSuccess ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;'"
                     x-text="reportMessage">
                </div>
            </template>

            <div class="it-grid-3">
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Email Penerima IT</div>
                    <div class="text-sm font-bold text-slate-900 mt-1 break-all">{{ $itAlertEmail }}</div>
                    <div class="text-xs text-slate-500 mt-1">Dapat diubah di Pengaturan Umum</div>
                </div>
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Jadwal Laporan Harian</div>
                    <div class="text-sm font-bold text-slate-900 mt-1">Setiap Hari • 21:30 WIB</div>
                    <div class="text-xs text-emerald-700 mt-1">Order, omzet, WA/Email, SLA, keamanan &amp; backup</div>
                </div>
                <div class="it-stat-box" style="background:#f8fafc;">
                    <div class="text-xs text-slate-500">Alert Insiden Real-Time</div>
                    <div class="text-sm font-bold text-rose-700 mt-1">Otomatis Seketika (Cooldown 15m)</div>
                    <div class="text-xs text-slate-500 mt-1">SLA Down/Degraded, Serangan High/Critical, Gagal WA, Backup Gagal, Error 500</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 2B: LOG KEAMANAN & DETEKSI SERANGAN                     -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'security'" style="display:none;" class="space-y-6">
        <div class="it-grid-4">
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Total Insiden (24 Jam)</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="secSummary.total_24h ?? 0"></div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="'Total seluruh riwayat: ' + (secSummary.total_all ?? 0)"></div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Tingkat Tinggi / Kritis</div>
                <div class="text-xl font-bold text-rose-600 mt-1 tabular-nums" x-text="secSummary.critical_high_24h ?? 0"></div>
                <div class="text-xs text-slate-500 mt-1">Perlu perhatian segera</div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Percobaan Serangan (24 Jam)</div>
                <div class="text-xl font-bold text-amber-600 mt-1 tabular-nums" x-text="secSummary.attack_probes_24h ?? 0"></div>
                <div class="text-xs text-slate-500 mt-1">SQLi, XSS, Path Probe, Akses IT</div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Login Gagal / Error 500</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="(secSummary.failed_logins_24h ?? 0) + ' / ' + (secSummary.server_errors_24h ?? 0)"></div>
                <div class="text-xs text-slate-500 mt-1">Gagal Login / Error Server 500</div>
            </div>
        </div>

        <div class="it-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">Log Keamanan &amp; Deteksi Serangan Real-Time</div>
                    <div class="text-xs text-slate-500 mt-0.5">Merekam otomatis percobaan SQL Injection, XSS, pemindaian file sensitif, brute-force/login gagal, 403/429, dan error server 500.</div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select class="it-select" style="width:auto;" x-model="secFilter.severity" @change="fetchSecurityEvents()">
                        <option value="">Semua Tingkat</option>
                        <option value="critical">Kritis</option>
                        <option value="high">Tinggi</option>
                        <option value="medium">Sedang</option>
                        <option value="low">Rendah</option>
                    </select>
                    <select class="it-select" style="width:auto;" x-model="secFilter.event_type" @change="fetchSecurityEvents()">
                        <option value="">Semua Jenis</option>
                        <option value="sqli_attempt">SQL Injection</option>
                        <option value="xss_attempt">XSS Attempt</option>
                        <option value="path_probe">Pemindaian Path Sensitif</option>
                        <option value="unauthorized_it_probe">Akses IT Tidak Sah</option>
                        <option value="failed_login">Login Gagal</option>
                        <option value="brute_force_lockout">Brute-Force Lockout</option>
                        <option value="forbidden_access">Akses Ditolak (403)</option>
                        <option value="rate_limited">Rate Limit (429)</option>
                        <option value="server_error">Error Server (500)</option>
                    </select>
                    <input type="text" class="it-input" style="width:200px;" x-model="secFilter.search" @keyup.enter="fetchSecurityEvents()" placeholder="Cari IP / URL / pesan...">
                    <button type="button" class="it-btn it-btn-primary" @click="fetchSecurityEvents()" :disabled="secLoading">
                        <span x-text="secLoading ? 'Memuat...' : 'Muat Ulang'"></span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="it-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Tingkat</th>
                            <th>Jenis Kejadian</th>
                            <th>IP Address</th>
                            <th>HTTP &amp; Endpoint</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="secEvents.length === 0">
                            <tr>
                                <td colspan="6" class="text-center py-8 text-slate-500">
                                    Tidak ada insiden keamanan atau serangan yang tercatat sesuai filter saat ini.
                                </td>
                            </tr>
                        </template>
                        <template x-for="ev in secEvents" :key="ev.id">
                            <tr>
                                <td class="text-slate-500 tabular-nums whitespace-nowrap" x-text="ev.created_at"></td>
                                <td class="whitespace-nowrap">
                                    <span class="it-badge"
                                          :class="ev.severity === 'critical' || ev.severity === 'high' ? 'it-badge-light-err' : (ev.severity === 'medium' ? 'it-badge-light-warn' : 'it-badge-light-info')"
                                          x-text="ev.severity.toUpperCase()"></span>
                                </td>
                                <td class="font-semibold text-slate-900 whitespace-nowrap" x-text="ev.event_type"></td>
                                <td class="tabular-nums text-slate-700 whitespace-nowrap" x-text="ev.ip_address || '-'"></td>
                                <td class="text-xs text-slate-600 max-w-xs truncate" :title="ev.url" x-text="(ev.method || '') + ' [' + (ev.status_code || '-') + '] ' + (ev.url || '')"></td>
                                <td class="text-xs text-slate-700" x-text="ev.summary"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Security Pagination -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-slate-600" x-show="secPage.total > 0">
                <div class="tabular-nums" x-text="'Halaman ' + secPage.current_page + ' dari ' + secPage.last_page + ' (Total ' + secPage.total + ' data)'"></div>
                <div class="flex items-center gap-2">
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="secLoading || secPage.current_page <= 1"
                            @click="fetchSecurityEvents(secPage.current_page - 1)">Sebelumnya</button>
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="secLoading || secPage.current_page >= secPage.last_page"
                            @click="fetchSecurityEvents(secPage.current_page + 1)">Berikutnya</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 2C: LOG AKTIVITAS SISTEM (AUDIT LOGS)                   -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'activity'" style="display:none;" class="space-y-6">
        <div class="it-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">Log Aktivitas Sistem (Audit Trail)</div>
                    <div class="text-xs text-slate-500 mt-0.5">Merekam seluruh login, logout, perubahan pengaturan, transaksi POS/refund, backup, dan aksi admin/staf (password &amp; token otomatis disamarkan).</div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" class="it-input" style="width:240px;" x-model="actFilter.search" @keyup.enter="fetchActivityLogs()" placeholder="Cari aksi, nama, email, IP...">
                    <button type="button" class="it-btn it-btn-primary" @click="fetchActivityLogs()" :disabled="actLoading">
                        <span x-text="actLoading ? 'Memuat...' : 'Muat Ulang'"></span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="it-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>IP Address</th>
                            <th>Detail Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="actLogs.length === 0">
                            <tr>
                                <td colspan="5" class="text-center py-8 text-slate-500">
                                    Belum ada log aktivitas tercatat.
                                </td>
                            </tr>
                        </template>
                        <template x-for="log in actLogs" :key="log.id">
                            <tr>
                                <td class="text-slate-500 tabular-nums whitespace-nowrap" x-text="log.created_at"></td>
                                <td class="whitespace-nowrap">
                                    <div class="font-semibold text-slate-900" x-text="log.user_name || 'Sistem'"></div>
                                    <div class="text-[11px] text-slate-500" x-text="(log.user_email || '-') + (log.user_role ? ' • ' + log.user_role : '')"></div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="it-badge it-badge-light-info" x-text="log.action"></span>
                                </td>
                                <td class="tabular-nums text-slate-600 whitespace-nowrap" x-text="log.ip_address || '-'"></td>
                                <td class="text-xs text-slate-600 max-w-md truncate" :title="log.new_values" x-text="log.new_values || '-'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Activity Pagination -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-slate-600" x-show="actPage.total > 0">
                <div class="tabular-nums" x-text="'Halaman ' + actPage.current_page + ' dari ' + actPage.last_page + ' (Total ' + actPage.total + ' data)'"></div>
                <div class="flex items-center gap-2">
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="actLoading || actPage.current_page <= 1"
                            @click="fetchActivityLogs(actPage.current_page - 1)">Sebelumnya</button>
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="actLoading || actPage.current_page >= actPage.last_page"
                            @click="fetchActivityLogs(actPage.current_page + 1)">Berikutnya</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 2D: POLA KUNJUNGAN, LOKASI & TELEMETRI CUSTOMER         -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'telemetry'" style="display:none;" class="space-y-6">
        <!-- KPI Row -->
        <div class="it-grid-4">
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Kunjungan Publik (24 Jam)</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="telSummary.visits_24h ?? 0"></div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="'Pengunjung Unik: ' + (telSummary.unique_visitors_24h ?? 0)"></div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Persetujuan Cookie (24 Jam)</div>
                <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums" x-text="(telSummary.consent_rate_pct ?? 0) + '%'"></div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums" x-text="(telSummary.consent_accepted_24h ?? 0) + ' kunjungan menyetujui'"></div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Event Perilaku (24 Jam)</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="telSummary.events_24h ?? 0"></div>
                <div class="text-xs text-slate-500 mt-1">Klik CTA, Scroll, Keluar Halaman</div>
            </div>
            <div class="it-stat-box">
                <div class="text-xs font-medium text-slate-500">Rata-rata Durasi Halaman</div>
                <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums" x-text="(telSummary.avg_duration_sec ?? 0) + ' dtk'"></div>
                <div class="text-xs text-slate-500 mt-1">Rata-rata 7 hari terakhir</div>
            </div>
        </div>

        <!-- Pattern Breakdown Grid -->
        <div class="it-grid-3">
            <div class="it-card space-y-3">
                <div class="it-card-title" style="margin-bottom:6px;"><span>Lokasi Pengunjung (7 Hari)</span></div>
                <template x-if="!telPatterns.top_locations || telPatterns.top_locations.length === 0">
                    <p class="text-xs text-slate-400">Belum ada data lokasi tercatat.</p>
                </template>
                <template x-for="(row, i) in (telPatterns.top_locations || [])" :key="i">
                    <div class="it-kv">
                        <span class="it-kv-k truncate" x-text="row.location"></span>
                        <span class="it-kv-v" x-text="row.total + 'x'"></span>
                    </div>
                </template>
            </div>

            <div class="it-card space-y-3">
                <div class="it-card-title" style="margin-bottom:6px;"><span>Halaman &amp; Sumber Trafik (7 Hari)</span></div>
                <template x-if="!telPatterns.top_pages || telPatterns.top_pages.length === 0">
                    <p class="text-xs text-slate-400">Belum ada data halaman.</p>
                </template>
                <template x-for="(row, i) in (telPatterns.top_pages || []).slice(0, 5)" :key="i">
                    <div class="it-kv">
                        <span class="it-kv-k truncate" x-text="row.page_url"></span>
                        <span class="it-kv-v" x-text="row.total + 'x'"></span>
                    </div>
                </template>
                <div class="pt-2 border-t border-slate-100 flex flex-wrap gap-1.5">
                    <template x-for="(s, j) in (telPatterns.top_sources || [])" :key="j">
                        <span class="it-badge it-badge-light-info" x-text="s.source_channel + ': ' + s.total"></span>
                    </template>
                </div>
            </div>

            <div class="it-card space-y-3">
                <div class="it-card-title" style="margin-bottom:6px;"><span>Perangkat &amp; Tombol Terpopuler</span></div>
                <template x-for="(d, i) in (telPatterns.top_devices || []).slice(0, 4)" :key="'d'+i">
                    <div class="it-kv">
                        <span class="it-kv-k truncate" x-text="d.label"></span>
                        <span class="it-kv-v" x-text="d.total + 'x'"></span>
                    </div>
                </template>
                <div class="pt-2 border-t border-slate-100 space-y-1">
                    <div class="text-[11px] font-semibold text-slate-500">Interaksi CTA Teratas:</div>
                    <template x-if="!telPatterns.top_ctas || telPatterns.top_ctas.length === 0">
                        <p class="text-xs text-slate-400">Menunggu interaksi pengunjung yang menyetujui cookie.</p>
                    </template>
                    <template x-for="(c, k) in (telPatterns.top_ctas || []).slice(0, 4)" :key="'c'+k">
                        <div class="flex justify-between text-xs text-slate-700 gap-2">
                            <span class="truncate" x-text="c.element_label"></span>
                            <span class="font-bold tabular-nums shrink-0" x-text="c.total + 'x'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Search & Live Tables -->
        <div class="it-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">Rekaman Kunjungan &amp; Metadata Real-Time</div>
                    <div class="text-xs text-slate-500 mt-0.5">Langsung merekam lokasi (IP-Geo/Timezone), perangkat, OS, browser, resolusi layar, UTM, dan status persetujuan cookie.</div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" class="it-input" style="width:230px;" x-model="telFilter.search" @keyup.enter="fetchTelemetry()" placeholder="Cari IP, lokasi, halaman, visitor...">
                    <button type="button" class="it-btn it-btn-primary" @click="fetchTelemetry()" :disabled="telLoading">
                        <span x-text="telLoading ? 'Memuat...' : 'Muat Ulang'"></span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="it-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Persetujuan</th>
                            <th>Lokasi &amp; Timezone</th>
                            <th>Halaman &amp; Sumber</th>
                            <th>Perangkat / OS / Layar</th>
                            <th>IP &amp; Visitor ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="telVisits.length === 0">
                            <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada kunjungan publik terekam.</td></tr>
                        </template>
                        <template x-for="v in telVisits" :key="v.id">
                            <tr>
                                <td class="text-slate-500 tabular-nums whitespace-nowrap" x-text="v.created_at"></td>
                                <td class="whitespace-nowrap">
                                    <span class="it-badge" :class="v.consent_status === 'accepted' ? 'it-badge-light-ok' : (v.consent_status === 'declined' ? 'it-badge-light-err' : 'it-badge-light-warn')" x-text="v.consent_status || 'pending'"></span>
                                </td>
                                <td>
                                    <div class="font-semibold text-slate-900" x-text="v.location || '-'"></div>
                                    <div class="text-[11px] text-slate-500" x-text="(v.timezone || '-') + (v.isp ? ' • ' + v.isp : '')"></div>
                                </td>
                                <td>
                                    <div class="font-medium text-slate-900" x-text="v.page_url"></div>
                                    <div class="text-[11px] text-slate-500" x-text="(v.source_channel || 'Direct') + (v.utm_campaign ? ' • ' + v.utm_campaign : '')"></div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="text-slate-800" x-text="(v.device || '-') + ' • ' + (v.os || '-') + ' • ' + (v.browser || '-')"></div>
                                    <div class="text-[11px] text-slate-500 tabular-nums" x-text="(v.screen_resolution || '-') + (v.language ? ' • ' + v.language : '')"></div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="tabular-nums text-slate-700" x-text="v.ip_address"></div>
                                    <div class="text-[11px] text-slate-400 tabular-nums" x-text="v.visitor_id || '-'"></div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Visits Pagination -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-slate-600" x-show="telVisitsPage.total > 0">
                <div class="tabular-nums" x-text="'Halaman ' + telVisitsPage.current_page + ' dari ' + telVisitsPage.last_page + ' (Total ' + telVisitsPage.total + ' kunjungan)'"></div>
                <div class="flex items-center gap-2">
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="telLoading || telVisitsPage.current_page <= 1"
                            @click="fetchTelemetry(telVisitsPage.current_page - 1, telEventsPage.current_page)">Sebelumnya</button>
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="telLoading || telVisitsPage.current_page >= telVisitsPage.last_page"
                            @click="fetchTelemetry(telVisitsPage.current_page + 1, telEventsPage.current_page)">Berikutnya</button>
                </div>
            </div>
        </div>

        <!-- Behavioral Interaction Events Table -->
        <div class="it-card space-y-4">
            <div class="it-card-title" style="margin-bottom:4px;">
                <span>Rekaman Pola Perilaku &amp; Interaksi Customer</span>
                <span class="text-xs font-normal text-slate-500">Klik CTA, Scroll Depth, Persetujuan Cookie &amp; Durasi Halaman</span>
            </div>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="it-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Event</th>
                            <th>Halaman</th>
                            <th>Elemen / Aksi</th>
                            <th>Durasi / Scroll</th>
                            <th>Lokasi &amp; Perangkat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="telEvents.length === 0">
                            <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada event perilaku tercatat (aktif otomatis setelah pengunjung klik Terima Semua pada banner cookie).</td></tr>
                        </template>
                        <template x-for="ev in telEvents" :key="ev.id">
                            <tr>
                                <td class="text-slate-500 tabular-nums whitespace-nowrap" x-text="ev.created_at"></td>
                                <td class="whitespace-nowrap"><span class="it-badge it-badge-light-info" x-text="ev.event_name"></span></td>
                                <td class="text-slate-800 max-w-xs truncate" x-text="ev.page_url || '-'"></td>
                                <td class="text-slate-700 max-w-xs truncate" :title="ev.element_label" x-text="ev.element_label || '-'"></td>
                                <td class="tabular-nums text-slate-700 whitespace-nowrap" x-text="(ev.duration_seconds !== null ? ev.duration_seconds + ' dtk' : '-') + ' / ' + (ev.scroll_percent !== null ? ev.scroll_percent + '%' : '-')"></td>
                                <td class="text-xs text-slate-600 whitespace-nowrap" x-text="(ev.location || '-') + ' • ' + (ev.device || '-') + ' (' + (ev.os || '-') + ')'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Events Pagination -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-slate-600" x-show="telEventsPage.total > 0">
                <div class="tabular-nums" x-text="'Halaman ' + telEventsPage.current_page + ' dari ' + telEventsPage.last_page + ' (Total ' + telEventsPage.total + ' event)'"></div>
                <div class="flex items-center gap-2">
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="telLoading || telEventsPage.current_page <= 1"
                            @click="fetchTelemetry(telVisitsPage.current_page, telEventsPage.current_page - 1)">Sebelumnya</button>
                    <button type="button" class="it-btn it-btn-outline" style="padding:6px 12px;font-size:12px;"
                            :disabled="telLoading || telEventsPage.current_page >= telEventsPage.last_page"
                            @click="fetchTelemetry(telVisitsPage.current_page, telEventsPage.current_page + 1)">Berikutnya</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 3: SMTP / EMAIL SANDBOX                                 -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'smtp'" style="display:none;" class="space-y-6">
        <div class="it-grid-2">
            <div class="it-card space-y-4">
                <div class="it-card-title">
                    <span>Uji Email &amp; SMTP Terisolasi</span>
                    <button type="button" class="it-btn it-btn-outline" style="padding:7px 12px;font-size:12px;" @click="probeSmtp()" :disabled="smtpLoading">
                        <span x-text="smtpProbing ? 'Memeriksa TCP...' : 'Cek Koneksi Port SMTP'"></span>
                    </button>
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
                    <div class="it-kv"><span class="it-kv-k">Sumber Konfigurasi</span><span class="it-kv-v">{{ $smtpInfo['source'] }}</span></div>
                    <div class="it-kv"><span class="it-kv-k">Host &amp; Port SMTP</span><span class="it-kv-v">{{ $smtpInfo['host'] }} : {{ $smtpInfo['port'] }} ({{ $smtpInfo['encryption'] }})</span></div>
                    <div class="it-kv"><span class="it-kv-k">Username</span><span class="it-kv-v">{{ $smtpInfo['username'] }}</span></div>
                    <div class="it-kv"><span class="it-kv-k">Password</span><span class="it-kv-v">{{ $smtpInfo['password_masked'] }}</span></div>
                    <div class="it-kv"><span class="it-kv-k">Email Pengirim</span><span class="it-kv-v">{{ $smtpInfo['from_address'] }}</span></div>
                </div>

                <div>
                    <label class="it-label">Email Tujuan Uji Coba</label>
                    <input type="email" class="it-input" x-model="smtpForm.to_email" placeholder="email-it@domain.com">
                </div>
                <div>
                    <label class="it-label">Subjek Email</label>
                    <input type="text" class="it-input" x-model="smtpForm.subject">
                </div>

                <button type="button" class="it-btn it-btn-primary" style="width:100%;" @click="sendSmtpTest()" :disabled="smtpLoading">
                    <span x-text="smtpLoading ? 'Mengirim Email...' : 'Kirim Email Uji (0 Catatan ke DB)'"></span>
                </button>
            </div>

            <div class="it-card space-y-4">
                <div class="it-card-title"><span>Hasil Pengujian SMTP</span></div>
                <template x-if="!smtpResult">
                    <div class="it-terminal" style="color:#94a3b8;">// Klik "Cek Koneksi Port SMTP" untuk mengecek apakah server bisa menjangkau host SMTP, atau kirim email percobaan terisolasi.</div>
                </template>
                <template x-if="smtpResult">
                    <div class="space-y-3">
                        <div style="padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;"
                             :style="smtpResult.success ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;'"
                             x-text="smtpResult.message">
                        </div>
                        <div class="it-terminal" x-text="JSON.stringify(smtpResult, null, 2)"></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SECTION 4: LARAVEL LOG TAIL (READ-ONLY)                         -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div x-show="tab === 'logs'" style="display:none;" class="space-y-4">
        <div class="it-card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">Catatan Log Aplikasi (storage/logs/laravel.log)</div>
                    <div class="text-xs text-slate-500 mt-0.5" x-text="logMeta"></div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select class="it-select" style="width:auto;" x-model="logFilter.level" @change="fetchLogs()">
                        <option value="ALL">Semua Level</option>
                        <option value="ERROR">Hanya ERROR</option>
                        <option value="WARNING">Hanya WARNING</option>
                        <option value="INFO">Hanya INFO</option>
                        <option value="CRITICAL">Hanya CRITICAL</option>
                    </select>
                    <select class="it-select" style="width:auto;" x-model="logFilter.lines" @change="fetchLogs()">
                        <option value="60">60 baris</option>
                        <option value="120">120 baris</option>
                        <option value="250">250 baris</option>
                    </select>
                    <button type="button" class="it-btn it-btn-primary" @click="fetchLogs()" :disabled="logsLoading">
                        <span x-text="logsLoading ? 'Memuat...' : 'Muat Ulang Log'"></span>
                    </button>
                </div>
            </div>

            <div class="it-terminal" style="max-height:520px;font-size:11.5px;" x-text="logText"></div>
        </div>
    </div>

</div>

<script>
function itConsoleApp() {
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    async function postJson(url, body = {}) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(body)
        });
        return await res.json();
    }

    return {
        tab: @json($activeSection ?? 'overview'),

        initActiveSection() {
            if (this.tab === 'logs') this.fetchLogs();
            if (this.tab === 'security') this.fetchSecurityEvents();
            if (this.tab === 'activity') this.fetchActivityLogs();
            if (this.tab === 'telemetry') this.fetchTelemetry();
        },

        switchTab(nextTab) {
            this.tab = nextTab;
            const url = new URL(window.location.href);
            url.searchParams.set('section', nextTab);
            window.history.replaceState({}, '', url);
            if (nextTab === 'logs' && !this.logsLoaded) this.fetchLogs();
            if (nextTab === 'security' && !this.secLoaded) this.fetchSecurityEvents();
            if (nextTab === 'activity' && !this.actLoaded) this.fetchActivityLogs();
            if (nextTab === 'telemetry' && !this.telLoaded) this.fetchTelemetry();
        },

        // SLA & Auto-Backup state
        sla: @json($slaSummary),
        backupSummary: @json($backupSummary),
        backupLoading: false,
        backupMessage: '',
        backupSuccess: true,

        // Security & Attack Log state
        secLoaded: false,
        secLoading: false,
        secSummary: @json($securitySummary),
        secFilter: { severity: '', event_type: '', search: '' },
        secEvents: [],
        secPage: { current_page: 1, last_page: 1, total: 0 },

        // Activity Audit Log state
        actLoaded: false,
        actLoading: false,
        actFilter: { search: '' },
        actLogs: [],
        actPage: { current_page: 1, last_page: 1, total: 0 },

        // Customer Behavioral Telemetry state
        telLoaded: false,
        telLoading: false,
        telFilter: { search: '' },
        telSummary: {},
        telPatterns: {},
        telVisits: [],
        telEvents: [],
        telVisitsPage: { current_page: 1, last_page: 1, total: 0 },
        telEventsPage: { current_page: 1, last_page: 1, total: 0 },

        // E-Ticket QR Sandbox state (WA + Email, 0 DB, 0 Disk)
        eticketLoading: false,
        eticketForm: {
            channels: 'both',
            to_email: @json($adminEmail),
            wa_provider: 'auto',
            customer_name: 'IT Sandbox Tester',
            outlet_name: 'MORE Hair Studio Bandung',
            service_name: 'Signature Haircut & Styling',
            stylist_name: 'Senior Stylist (Dummy)',
            stylist_phone: '',
            stylist_email: '',
            booking_date: '{{ now()->addDay()->format('Y-m-d') }}',
            booking_time: '14:00',
            price: 150000,
            attach_pdf: true,
            include_stylist_alert: true,
            dry_run: false
        },
        eticketResult: null,

        // WhatsApp Sandbox state
        waLoading: false,
        waProbing: false,
        waForm: {
            mode: 'ping',
            provider: 'auto',
            custom_message: '',
            dry_run: false
        },
        waResult: null,
        waHistory: [],

        // System Probe state
        sysLoading: false,
        sysResult: null,

        // Daily IT Report & Incident Alert state
        reportLoading: false,
        incidentTestLoading: false,
        reportMessage: '',
        reportSuccess: false,

        // SMTP state
        smtpLoading: false,
        smtpProbing: false,
        smtpForm: {
            to_email: @json($adminEmail),
            subject: '[IT SANDBOX] Pengujian SMTP MORE Hair Studio'
        },
        smtpResult: null,

        // Logs state
        logsLoaded: false,
        logsLoading: false,
        logFilter: { level: 'ALL', lines: 120 },
        logText: '// Klik "Muat Ulang Log" untuk membaca catatan laravel.log...',
        logMeta: 'Mode baca saja (maksimal 256 KB terakhir)',

        async sendEticketTest() {
            this.eticketLoading = true;
            try {
                this.eticketResult = await postJson("{{ route('admin.it-console.eticket.test') }}", this.eticketForm);
            } catch (err) {
                this.eticketResult = { success: false, message: 'Gagal terhubung: ' + err.message };
            } finally {
                this.eticketLoading = false;
            }
        },

        async probeWhatsApp() {
            this.waLoading = true;
            this.waProbing = true;
            try {
                const data = await postJson("{{ route('admin.it-console.whatsapp.probe') }}", {
                    provider: this.waForm.provider
                });
                this.waResult = data;
                this.waHistory.unshift({
                    time: new Date().toLocaleTimeString(),
                    mode: 'Cek Koneksi Device',
                    provider: (data.provider || '-').toUpperCase(),
                    http_status: data.http_status,
                    latency_ms: data.latency_ms ?? 0,
                    success: !!data.success
                });
            } catch (err) {
                this.waResult = { success: false, message: 'Gagal terhubung: ' + err.message };
            } finally {
                this.waLoading = false;
                this.waProbing = false;
            }
        },

        async sendWhatsAppTest() {
            this.waLoading = true;
            try {
                const data = await postJson("{{ route('admin.it-console.whatsapp.test') }}", this.waForm);
                this.waResult = data;
                this.waHistory.unshift({
                    time: new Date().toLocaleTimeString(),
                    mode: (this.waForm.dry_run ? '[Simulasi] ' : '') + this.waForm.mode,
                    provider: (data.provider || '-').toUpperCase(),
                    http_status: data.http_status,
                    latency_ms: data.latency_ms ?? 0,
                    success: !!data.success
                });
            } catch (err) {
                this.waResult = { success: false, message: 'Gagal terhubung: ' + err.message };
            } finally {
                this.waLoading = false;
            }
        },

        async probeSystem() {
            this.sysLoading = true;
            try {
                const data = await postJson("{{ route('admin.it-console.system.probe') }}", { record_sla: true });
                this.sysResult = data;
                if (data.sla) {
                    this.sla = data.sla;
                }
            } catch (err) {
                this.sysResult = { success: false, error: err.message };
            } finally {
                this.sysLoading = false;
            }
        },

        async runBackupNow() {
            this.backupLoading = true;
            this.backupMessage = '';
            try {
                const data = await postJson("{{ route('admin.it-console.backup.run') }}", { compress: true });
                this.backupSuccess = !!data.success;
                this.backupMessage = data.message || 'Backup selesai.';
                if (data.summary) {
                    this.backupSummary = data.summary;
                }
            } catch (err) {
                this.backupSuccess = false;
                this.backupMessage = 'Gagal menjalankan backup: ' + err.message;
            } finally {
                this.backupLoading = false;
            }
        },

        async sendDailyReportNow() {
            this.reportLoading = true;
            this.reportMessage = '';
            try {
                const data = await postJson("{{ route('admin.it-console.report.daily') }}", {});
                this.reportSuccess = !!data.success;
                this.reportMessage = data.message || 'Laporan harian selesai diproses.';
            } catch (err) {
                this.reportSuccess = false;
                this.reportMessage = 'Gagal mengirim laporan harian: ' + err.message;
            } finally {
                this.reportLoading = false;
            }
        },

        async sendIncidentTestNow() {
            this.incidentTestLoading = true;
            this.reportMessage = '';
            try {
                const data = await postJson("{{ route('admin.it-console.report.incident-test') }}", {});
                this.reportSuccess = !!data.success;
                this.reportMessage = data.message || 'Uji alert insiden selesai diproses.';
            } catch (err) {
                this.reportSuccess = false;
                this.reportMessage = 'Gagal mengirim uji alert insiden: ' + err.message;
            } finally {
                this.incidentTestLoading = false;
            }
        },

        async fetchSecurityEvents(page = 1) {
            this.secLoading = true;
            try {
                const params = new URLSearchParams();
                params.set('page', page);
                params.set('per_page', 15);
                if (this.secFilter.severity) params.set('severity', this.secFilter.severity);
                if (this.secFilter.event_type) params.set('event_type', this.secFilter.event_type);
                if (this.secFilter.search) params.set('search', this.secFilter.search);
                const res = await fetch("{{ route('admin.it-console.security-events') }}" + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.secLoaded = true;
                this.secEvents = data.events || [];
                if (data.summary) this.secSummary = data.summary;
                if (data.pagination) this.secPage = data.pagination;
            } catch (err) {
                this.secEvents = [];
            } finally {
                this.secLoading = false;
            }
        },

        async fetchActivityLogs(page = 1) {
            this.actLoading = true;
            try {
                const params = new URLSearchParams();
                params.set('page', page);
                params.set('per_page', 15);
                if (this.actFilter.search) params.set('search', this.actFilter.search);
                const res = await fetch("{{ route('admin.it-console.activity-logs') }}" + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.actLoaded = true;
                this.actLogs = data.logs || [];
                if (data.pagination) this.actPage = data.pagination;
            } catch (err) {
                this.actLogs = [];
            } finally {
                this.actLoading = false;
            }
        },

        async fetchTelemetry(visitsPage = 1, eventsPage = 1) {
            this.telLoading = true;
            try {
                const params = new URLSearchParams();
                params.set('visits_page', visitsPage);
                params.set('events_page', eventsPage);
                params.set('per_page', 15);
                if (this.telFilter.search) params.set('search', this.telFilter.search);
                const res = await fetch("{{ route('admin.it-console.telemetry') }}" + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.telLoaded = true;
                this.telSummary = data.summary || {};
                this.telPatterns = data.patterns || {};
                this.telVisits = data.recent_visits || [];
                this.telEvents = data.recent_events || [];
                if (data.visits_pagination) this.telVisitsPage = data.visits_pagination;
                if (data.events_pagination) this.telEventsPage = data.events_pagination;
            } catch (err) {
                this.telVisits = [];
                this.telEvents = [];
            } finally {
                this.telLoading = false;
            }
        },

        async probeSmtp() {
            this.smtpLoading = true;
            this.smtpProbing = true;
            try {
                this.smtpResult = await postJson("{{ route('admin.it-console.smtp.probe') }}");
            } catch (err) {
                this.smtpResult = { success: false, message: err.message };
            } finally {
                this.smtpLoading = false;
                this.smtpProbing = false;
            }
        },

        async sendSmtpTest() {
            this.smtpLoading = true;
            try {
                this.smtpResult = await postJson("{{ route('admin.it-console.smtp.test') }}", this.smtpForm);
            } catch (err) {
                this.smtpResult = { success: false, message: err.message };
            } finally {
                this.smtpLoading = false;
            }
        },

        async fetchLogs() {
            this.logsLoading = true;
            try {
                const url = "{{ route('admin.it-console.logs') }}" + `?level=${encodeURIComponent(this.logFilter.level)}&lines=${encodeURIComponent(this.logFilter.lines)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.logsLoaded = true;
                if (!data.exists) {
                    this.logText = '// File storage/logs/laravel.log belum ditemukan.';
                    this.logMeta = 'File tidak ditemukan';
                } else {
                    this.logMeta = `Ukuran file: ${data.size_kb} KB • Menampilkan ${data.total_returned} baris terakhir`;
                    this.logText = data.lines.length ? data.lines.join('\n') : '// Tidak ada baris log yang cocok dengan filter.';
                }
            } catch (err) {
                this.logText = '// Gagal membaca log: ' + err.message;
            } finally {
                this.logsLoading = false;
            }
        }
    };
}
</script>
@endsection
