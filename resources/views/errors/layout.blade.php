<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Informasi Layanan') — MORE Hair Studio</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/logokotak.png">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(180deg, #fafaf9 0%, #f1f5f9 100%);
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }
        .err-card {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 40px 32px 34px;
            box-shadow: 0 18px 45px -20px rgba(15, 23, 42, 0.12);
            text-align: center;
        }
        .err-logo-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            padding-bottom: 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid #f1f5f9;
        }
        .err-logo {
            height: 36px;
            width: auto;
            object-fit: contain;
        }
        .err-icon-wrap {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .err-icon-amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .err-icon-blue  { background: #eff6ff; color: #0A3D91; border: 1px solid #bfdbfe; }
        .err-icon-rose  { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .err-icon-slate { background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; }

        .err-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .err-badge-amber { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .err-badge-blue  { background: #eff6ff; color: #0A3D91; border: 1px solid #bfdbfe; }
        .err-badge-rose  { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
        .err-badge-slate { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }

        .err-title {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.3;
            color: #0f172a;
            letter-spacing: -0.015em;
            margin-bottom: 10px;
        }
        .err-desc {
            font-size: 14px;
            line-height: 1.65;
            color: #475569;
            margin-bottom: 22px;
        }
        .err-hint {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12.5px;
            color: #64748b;
            line-height: 1.55;
            margin-bottom: 26px;
            text-align: left;
        }
        .err-hint strong { color: #334155; }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .err-btn-primary {
            background: #0A3D91;
            color: #ffffff;
        }
        .err-btn-primary:hover {
            background: #082f70;
        }
        .err-btn-outline {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .err-btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .err-footer {
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid #f1f5f9;
            font-size: 12px;
            color: #94a3b8;
        }
        @media (max-width: 480px) {
            .err-card { padding: 30px 20px 26px; border-radius: 20px; }
            .err-title { font-size: 19px; }
            .err-actions { flex-direction: column; }
            .err-btn { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="err-card" role="main">
        <!-- MORE Hair Studio Brand Logo -->
        <div class="err-logo-wrap">
            <a href="/" aria-label="MORE Hair Studio">
                <img src="/logo/logo.png?v=3"
                     alt="MORE Hair Studio"
                     class="err-logo"
                     onerror="this.style.display='none';document.getElementById('logo-fallback').style.display='block';">
                <span id="logo-fallback" style="display:none;font-size:18px;font-weight:800;letter-spacing:0.06em;color:#0f172a;">MORE HAIR STUDIO</span>
            </a>
        </div>

        <!-- Status Icon -->
        <div class="err-icon-wrap @yield('icon_style', 'err-icon-blue')">
            @yield('icon')
        </div>

        <!-- Status Pill (NO numeric HTTP error codes) -->
        <div>
            <span class="err-badge @yield('badge_style', 'err-badge-blue')">
                @yield('category', 'Informasi Layanan')
            </span>
        </div>

        <!-- Clear Human-Friendly Headline & Explanation -->
        <h1 class="err-title">@yield('heading', 'Layanan Sedang Menyesuaikan')</h1>
        <p class="err-desc">@yield('message', 'Saat ini halaman belum dapat ditampilkan. Silakan coba beberapa saat lagi.')</p>

        @hasSection('hint')
            <div class="err-hint">
                @yield('hint')
            </div>
        @endif

        <!-- Recovery Actions -->
        <div class="err-actions">
            @yield('actions')
        </div>

        <div class="err-footer">
            &copy; {{ date('Y') }} MORE Hair Studio &bull; Layanan Pelanggan &amp; Reservasi
        </div>
    </main>
</body>
</html>
