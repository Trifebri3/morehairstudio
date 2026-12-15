@php
    $isSuperAdmin = auth()->user()->role === 'super_admin';
    $isItMode = $isSuperAdmin && (session('it_console_mode') === true || request()->routeIs('admin.it-console.*'));
    $currentItSection = request()->query('section', 'overview');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('page_title', $isItMode ? 'Dashboard Teknis IT' : 'Dashboard') — {{ $isItMode ? 'MORE IT Console' : 'MORE Admin' }}</title>

    <!-- Clean Standard UI Font (Inter + System Sans-Serif) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/admin.css', 'resources/js/app.js'])

    <style>
        /* Fallback HCD base rules so typography & shell stay clean even before Vite rebuild on server */
        body.admin-shell,
        body.admin-shell * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif !important;
        }
        body.admin-shell code,
        body.admin-shell pre,
        body.admin-shell kbd,
        body.admin-shell samp,
        body.admin-shell .it-terminal {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        }
    </style>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="admin-shell bg-slate-50 text-slate-900 min-h-screen flex antialiased"
      x-data="{
          sidebarOpen: window.innerWidth >= 1024,
          mobileOpen: false
      }"
      @resize.window="if (window.innerWidth >= 1024) { mobileOpen = false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="mobileOpen"
         x-transition.opacity
         @click="mobileOpen = false"
         class="lg:hidden fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40"
         style="display: none;"></div>

    <!-- Sidebar (Switches cleanly between Business Mode and Dedicated IT Mode) -->
    <aside class="{{ $isItMode ? 'it-sidebar bg-[#0f172a] border-slate-800' : 'bg-white border-slate-200' }} border-r flex flex-col z-50 fixed inset-y-0 left-0 lg:sticky lg:top-0 h-screen transition-all duration-200 ease-out shrink-0"
           :class="[
               mobileOpen ? 'translate-x-0 w-64 shadow-xl' : '-translate-x-full lg:translate-x-0',
               sidebarOpen ? 'lg:w-64' : 'lg:w-[72px]'
           ]">

        <!-- Sidebar Brand Header -->
        <div class="h-16 flex items-center justify-between px-4 border-b {{ $isItMode ? 'border-slate-800' : 'border-slate-200' }} shrink-0">
            <div class="flex items-center gap-2.5 min-w-0" x-show="sidebarOpen || mobileOpen">
                @if($isItMode)
                    <a href="{{ route('admin.it-console.index', ['section' => 'overview']) }}" class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-sm font-bold text-white block leading-tight truncate">IT Technical</span>
                            <span class="text-[10px] font-medium text-emerald-400 block leading-tight truncate">Mode Konfigurasi</span>
                        </div>
                    </a>
                @else
                    <a href="{{ $isSuperAdmin ? route('admin.dashboard') : (auth()->user()->role === 'outlet_admin' ? route('outlet.dashboard') : route('stylist.dashboard')) }}" class="flex items-center shrink-0">
                        <img src="/logo/logo.png?v=3" alt="MORE Hair Studio" class="h-6 w-auto object-contain">
                    </a>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200 truncate">
                        {{ $isSuperAdmin ? 'Super Admin' : (auth()->user()->role === 'outlet_admin' ? 'Admin Cabang' : 'Stylist') }}
                    </span>
                @endif
            </div>

            <div x-show="!sidebarOpen && !mobileOpen" class="hidden lg:flex w-full justify-center">
                @if($isItMode)
                    <a href="{{ route('admin.it-console.index', ['section' => 'overview']) }}" title="IT Technical Mode" class="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </a>
                @else
                    <a href="{{ $isSuperAdmin ? route('admin.dashboard') : (auth()->user()->role === 'outlet_admin' ? route('outlet.dashboard') : route('stylist.dashboard')) }}" title="MORE Hair Studio">
                        <img src="/logokotak.png?v=3" alt="MORE" class="h-7 w-7 object-contain">
                    </a>
                @endif
            </div>

            <!-- Desktop Collapse Toggle -->
            <button type="button"
                    @click="sidebarOpen = !sidebarOpen"
                    x-show="sidebarOpen"
                    title="Ciutkan Sidebar"
                    class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $isItMode ? 'text-slate-400 hover:text-white hover:bg-slate-800' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100' }} transition shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>

            <!-- Mobile Close Button -->
            <button type="button"
                    @click="mobileOpen = false"
                    aria-label="Tutup Menu"
                    class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $isItMode ? 'text-slate-400 hover:text-white hover:bg-slate-800' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100' }} transition shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Expand button when collapsed on desktop -->
        <div x-show="!sidebarOpen && !mobileOpen" class="hidden lg:flex justify-center py-2 border-b {{ $isItMode ? 'border-slate-800' : 'border-slate-100' }}">
            <button type="button"
                    @click="sidebarOpen = true"
                    title="Perluas Sidebar"
                    class="inline-flex items-center justify-center w-9 h-8 rounded-lg {{ $isItMode ? 'text-slate-400 hover:text-white hover:bg-slate-800' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100' }} transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
                </svg>
            </button>
        </div>

        <!-- Grouped HCD Navigation -->
        <nav class="flex-1 px-3 py-3 overflow-y-auto select-none space-y-0.5" aria-label="Navigasi Utama">
            @if($isItMode)
                <!-- ═══════════════════════════════════════════════════════════════ -->
                <!-- DEDICATED IT TECHNICAL MENU (HIDDEN WORKSPACE)                  -->
                <!-- ═══════════════════════════════════════════════════════════════ -->
                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Monitoring, Keamanan &amp; SLA</div>
                <a href="{{ route('admin.it-console.index', ['section' => 'overview']) }}"
                   title="Dashboard Teknis IT"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'overview' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Dashboard Teknis IT</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'system']) }}"
                   title="Kesehatan, SLA & Auto-Backup"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'system' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Kesehatan, SLA &amp; Backup</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'security']) }}"
                   title="Log Keamanan & Serangan"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'security' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Log Keamanan &amp; Serangan</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'activity']) }}"
                   title="Log Aktivitas Sistem"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'activity' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Log Aktivitas Sistem</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'telemetry']) }}"
                   title="Pola & Telemetri Customer"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'telemetry' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Pola &amp; Telemetri Customer</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'logs']) }}"
                   title="Log Aplikasi (Laravel)"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'logs' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Log Aplikasi (Laravel)</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Testing Terisolasi (0 Data Real)</div>
                <a href="{{ route('admin.it-console.index', ['section' => 'eticket']) }}"
                   title="Sandbox E-Ticket QR (WA + Email)"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'eticket' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Sandbox E-Ticket QR</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'whatsapp']) }}"
                   title="Sandbox WhatsApp (082129711623)"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'whatsapp' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Sandbox WhatsApp</span>
                </a>
                <a href="{{ route('admin.it-console.index', ['section' => 'smtp']) }}"
                   title="Sandbox Email & SMTP"
                   class="admin-nav-link {{ request()->routeIs('admin.it-console.index') && $currentItSection === 'smtp' ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Sandbox Email &amp; SMTP</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Konfigurasi &amp; Gateway</div>
                <a href="{{ route('admin.settings') }}"
                   title="Pengaturan Sistem & API"
                   class="admin-nav-link {{ request()->routeIs('admin.settings*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Pengaturan Sistem &amp; API</span>
                </a>
                <a href="{{ route('admin.whatsapp') }}"
                   title="Gateway & Pusat WhatsApp"
                   class="admin-nav-link {{ request()->routeIs('admin.whatsapp') || request()->routeIs('admin.whatsapp.*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Gateway WhatsApp</span>
                </a>
                <a href="{{ route('admin.whatsapp-logs') }}"
                   title="Riwayat Log WhatsApp"
                   class="admin-nav-link {{ request()->routeIs('admin.whatsapp-logs') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h10M4 18h6"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Riwayat Log WhatsApp</span>
                </a>
                <a href="{{ route('admin.email') }}"
                   title="Gateway & Pusat Email"
                   class="admin-nav-link {{ request()->routeIs('admin.email*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Gateway Email</span>
                </a>
                <a href="{{ route('admin.seo') }}"
                   title="Pengaturan SEO & Meta"
                   class="admin-nav-link {{ request()->routeIs('admin.seo*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Pengaturan SEO &amp; Meta</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Database &amp; Hak Akses</div>
                <a href="{{ route('admin.database-research') }}"
                   title="Riset Database"
                   class="admin-nav-link {{ request()->routeIs('admin.database-research*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Riset Database</span>
                </a>
                <a href="{{ route('admin.database-backup') }}"
                   title="Backup & Restore Database"
                   class="admin-nav-link {{ request()->routeIs('admin.database-backup*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Backup &amp; Restore DB</span>
                </a>
                <a href="{{ route('admin.users.index') }}"
                   title="Akun Admin & Staf"
                   class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Akun Admin &amp; Staf</span>
                </a>

            @elseif($isSuperAdmin)
                <!-- ═══════════════════════════════════════════════════════════════ -->
                <!-- BUSINESS & STUDIO OPERATIONS MENU (CLEAN & UNCLUTTERED)         -->
                <!-- ═══════════════════════════════════════════════════════════════ -->
                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Utama</div>
                <a href="{{ route('admin.dashboard') }}"
                   title="Dashboard"
                   class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Dashboard</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Operasional Studio</div>
                <a href="{{ route('admin.outlets') }}" title="Cabang Studio" class="admin-nav-link {{ request()->routeIs('admin.outlets*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Cabang Studio</span>
                </a>
                <a href="{{ route('admin.services') }}" title="Layanan & Harga" class="admin-nav-link {{ request()->routeIs('admin.services*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879a3 3 0 11-4.242-4.242 3 3 0 014.242 0M12 12L9.121 9.121m0 0A3 3 0 104.879 4.879a3 3 0 004.242 4.242z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Layanan &amp; Harga</span>
                </a>
                <a href="{{ route('admin.stylists') }}" title="Daftar Stylist" class="admin-nav-link {{ request()->routeIs('admin.stylists*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Daftar Stylist</span>
                </a>
                <a href="{{ route('admin.pos') }}" title="Kasir (POS)" class="admin-nav-link {{ request()->routeIs('admin.pos*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Kasir (POS)</span>
                </a>
                <a href="{{ route('admin.transactions') }}" title="Riwayat Transaksi" class="admin-nav-link {{ request()->routeIs('admin.transactions*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Riwayat Transaksi</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Pelanggan &amp; Promosi</div>
                <a href="{{ route('admin.customers') }}" title="Data Pelanggan" class="admin-nav-link {{ request()->routeIs('admin.customers*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Data Pelanggan</span>
                </a>
                <a href="{{ route('admin.crm') }}" title="Analisis Pelanggan" class="admin-nav-link {{ request()->routeIs('admin.crm*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Analisis Pelanggan</span>
                </a>
                <a href="{{ route('admin.promotions') }}" title="Promo & Diskon" class="admin-nav-link {{ request()->routeIs('admin.promotions*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Promo &amp; Diskon</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Website &amp; Laporan</div>
                <a href="{{ route('admin.cms') }}" title="Konten Website" class="admin-nav-link {{ request()->routeIs('admin.cms*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Konten Website</span>
                </a>
                <a href="{{ route('admin.analytics') }}" title="Laporan & Analitik" class="admin-nav-link {{ request()->routeIs('admin.analytics*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Laporan &amp; Analitik</span>
                </a>

            @elseif(auth()->user()->role === 'outlet_admin')
                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Kelola Cabang</div>
                <a href="{{ route('outlet.dashboard') }}" title="Dashboard" class="admin-nav-link {{ request()->routeIs('outlet.dashboard') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Dashboard</span>
                </a>
                <a href="{{ route('outlet.bookings') }}" title="Daftar Reservasi" class="admin-nav-link {{ request()->routeIs('outlet.bookings*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Daftar Reservasi</span>
                </a>
                <a href="{{ route('outlet.stylists') }}" title="Daftar Stylist" class="admin-nav-link {{ request()->routeIs('outlet.stylists*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Daftar Stylist</span>
                </a>
                <a href="{{ route('outlet.attendance') }}" title="Absensi Staf" class="admin-nav-link {{ request()->routeIs('outlet.attendance*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Absensi Staf</span>
                </a>
                <a href="{{ route('admin.crm') }}" title="Analisis Pelanggan" class="admin-nav-link {{ request()->routeIs('admin.crm*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Analisis Pelanggan</span>
                </a>

                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Kasir &amp; Pembayaran</div>
                <a href="{{ route('outlet.pos') }}" title="Kasir (POS)" class="admin-nav-link {{ request()->routeIs('outlet.pos*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Kasir (POS)</span>
                </a>
                <a href="{{ route('outlet.transactions') }}" title="Riwayat Transaksi" class="admin-nav-link {{ request()->routeIs('outlet.transactions*') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Riwayat Transaksi</span>
                </a>

            @elseif(auth()->user()->role === 'stylist')
                <div class="admin-nav-group-label" x-show="sidebarOpen || mobileOpen">Hair Artist</div>
                <a href="{{ route('stylist.dashboard') }}" title="Dasbor Stylist" class="admin-nav-link {{ request()->routeIs('stylist.dashboard') ? 'is-active' : '' }}" :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Dasbor Stylist</span>
                </a>
            @endif
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-3 border-t {{ $isItMode ? 'border-slate-800 bg-slate-900/80' : 'border-slate-200 bg-slate-50/70' }} shrink-0 space-y-2">
            @if($isItMode)
                <!-- Switch Back to Business Mode Button -->
                <a href="{{ route('admin.it-console.exit') }}"
                   title="Kembali ke Dashboard Bisnis"
                   class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 transition"
                   :class="(!sidebarOpen && !mobileOpen) ? 'justify-center px-2' : ''">
                    <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                    </svg>
                    <span x-show="sidebarOpen || mobileOpen" class="truncate">Kembali ke Bisnis</span>
                </a>
            @endif

            <div class="flex items-center justify-between gap-2" :class="(!sidebarOpen && !mobileOpen) ? 'flex-col' : ''">
                <a href="{{ route('profile') }}"
                   class="flex items-center gap-2.5 min-w-0 flex-1 rounded-lg p-1 {{ $isItMode ? 'hover:bg-slate-800' : 'hover:bg-slate-100' }} transition"
                   x-show="sidebarOpen || mobileOpen"
                   title="Pengaturan Akun &amp; Profil">
                    @if(auth()->user()->isStylist() && auth()->user()->stylist)
                        <img src="{{ auth()->user()->stylist->display_photo }}" alt="{{ auth()->user()->name }}" class="h-8 w-8 rounded-lg object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="h-8 w-8 rounded-lg {{ $isItMode ? 'bg-emerald-600' : 'bg-[#0A3D91]' }} text-white font-semibold flex items-center justify-center text-xs uppercase shrink-0">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold {{ $isItMode ? 'text-slate-100' : 'text-slate-800' }} truncate leading-tight">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] {{ $isItMode ? 'text-slate-400' : 'text-slate-500' }} truncate leading-tight mt-0.5">{{ auth()->user()->email }}</p>
                    </div>
                </a>

                <div class="flex items-center gap-1 shrink-0">
                    @if($isSuperAdmin && !$isItMode)
                        <!-- 1 Discreet Stealth Icon to Switch to Hidden IT Technical Dashboard & Menu -->
                        <a href="{{ route('admin.it-console.enter') }}"
                           aria-label="System"
                           style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:6px;color:#94a3b8;opacity:0.14;transition:opacity 0.2s ease, color 0.2s ease;"
                           onmouseover="this.style.opacity='0.8';this.style.color='#0f172a';"
                           onmouseout="this.style.opacity='0.14';this.style.color='#94a3b8';">
                            <svg style="width:13px;height:13px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Keluar"
                                class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg text-xs font-medium {{ $isItMode ? 'text-slate-400 hover:text-rose-400 hover:bg-rose-500/10' : 'text-slate-500 hover:text-rose-600 hover:bg-rose-50' }} transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span x-show="sidebarOpen || mobileOpen" class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace Column -->
    <div class="flex-1 flex flex-col min-w-0">
        @if(session()->has('impersonator_id'))
            <div class="bg-[#0A3D91] text-white text-xs py-2.5 px-4 sm:px-6 flex flex-col sm:flex-row justify-between items-center z-40 gap-2">
                <div class="text-center sm:text-left">
                    Anda sedang masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ str_replace('_', ' ', auth()->user()->role) }}).
                </div>
                <a href="{{ route('impersonate.stop') }}" class="bg-white text-[#0A3D91] px-3 py-1 rounded-lg font-semibold hover:bg-slate-100 transition text-xs shrink-0">
                    Kembali ke Super Admin
                </a>
            </div>
        @endif

        <!-- Sticky Top Bar -->
        <header class="h-16 bg-white/95 backdrop-blur-sm border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-30 shrink-0 gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <!-- Mobile Drawer Toggle -->
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        aria-label="Buka Menu Navigasi"
                        class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="flex items-center gap-2.5 min-w-0">
                    <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate">
                        @yield('page_title', $isItMode ? 'Dashboard Teknis IT' : 'Dashboard')
                    </h1>
                    @if($isItMode)
                        <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-900 text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Mode Teknis IT
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($isItMode)
                    <a href="{{ route('admin.it-console.index', ['section' => 'whatsapp']) }}"
                       class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-3 py-2 rounded-lg transition">
                        <span>Sandbox WA (082129711623)</span>
                    </a>
                    <a href="{{ route('admin.it-console.exit') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 rounded-lg transition shadow-xs">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/></svg>
                        <span>Dashboard Bisnis</span>
                    </a>
                @else
                    @if($isSuperAdmin)
                        <a href="{{ route('admin.cms') }}"
                           class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium bg-[#0A3D91] hover:bg-[#082f70] text-white px-3.5 py-2 rounded-lg transition shadow-xs">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Konten Web</span>
                        </a>
                    @endif
                    <a href="{{ route('home') }}" target="_blank"
                       class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 px-3 py-2 rounded-lg transition">
                        <span>Lihat Website</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                    <a href="{{ route('tablet.dashboard') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 text-xs font-medium bg-slate-100 hover:bg-slate-200/80 text-slate-700 px-3 py-2 rounded-lg border border-slate-200 transition">
                        <svg class="w-3.5 h-3.5 text-[#0A3D91]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span class="hidden sm:inline">Mode Tablet</span>
                        <span class="sm:hidden">Tablet</span>
                    </a>
                @endif
            </div>
        </header>

        <!-- Responsive Page Content Container -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 min-w-0">
            <div class="max-w-[1440px] w-full mx-auto">
                @yield('content')
            </div>
        </main>
    </div>

    @if($isSuperAdmin)
    <script>
        document.addEventListener('keydown', function (e) {
            if (e.ctrlKey && e.shiftKey && e.altKey && (e.key === 'I' || e.key === 'i')) {
                e.preventDefault();
                window.location.href = "{{ $isItMode ? route('admin.it-console.exit') : route('admin.it-console.enter') }}";
            }
        });
    </script>
    @endif
</body>
</html>
