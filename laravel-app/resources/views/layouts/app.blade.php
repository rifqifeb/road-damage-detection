<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Road Damage Detection — AI-powered road condition analysis" />
    <title>@yield('title', 'Road Damage Detection')</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

    {{-- Leaflet CSS (for dashboard map) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:        #0d0f17;
            --surface:   #151824;
            --surface2:  #1c2032;
            --border:    #252a3d;
            --accent:    #4f8ef7;
            --accent2:   #7c5cfc;
            --danger:    #ef4444;
            --warning:   #f59e0b;
            --success:   #22c55e;
            --text:      #e4e8f5;
            --muted:     #6b7280;
            --radius:    14px;
            --shadow:    0 8px 40px rgba(0,0,0,.45);
        }

        [data-theme="light"] {
            --bg:        #f8fafc;
            --surface:   #ffffff;
            --surface2:  #f1f5f9;
            --border:    #e2e8f0;
            --text:      #0f172a;
            --muted:     #64748b;
            --shadow:    0 8px 40px rgba(0,0,0,.08);
        }

        html { font-size: 16px; scroll-behavior: smooth; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* ── Sidebar ─────────────────────────────────────────────────────── */
        .sidebar {
            width: 240px;
            min-height: 100vh;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 28px 20px;
            position: sticky;
            top: 0;
            flex-shrink: 0;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 36px;
        }

        .sidebar-logo .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }

        .sidebar-logo .logo-text {
            font-size: .85rem;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -.3px;
        }
        .sidebar-logo .logo-text span { color: var(--accent); }

        .nav-label {
            font-size: .65rem;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 10px;
            padding-left: 8px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--muted);
            font-size: .88rem;
            font-weight: 500;
            transition: background .2s, color .2s;
            margin-bottom: 4px;
        }
        .nav-item:hover, .nav-item.active {
            background: var(--surface2);
            color: var(--text);
        }
        .nav-item.active { color: var(--accent); }
        .nav-item .nav-icon { font-size: 18px; }

        /* ── Main content ─────────────────────────────────────────────────── */
        .main {
            flex: 1;
            padding: 36px 40px;
            overflow-x: hidden;
        }

        .page-header {
            margin-bottom: 32px;
        }
        .page-header h1 {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -.5px;
        }
        .page-header p { color: var(--muted); margin-top: 4px; }

        /* ── Cards ────────────────────────────────────────────────────────── */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px;
            box-shadow: var(--shadow);
        }

        /* ── Buttons ──────────────────────────────────────────────────────── */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 10px;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: transform .15s, opacity .15s, box-shadow .15s;
            text-decoration: none;
        }
        .btn:hover { transform: translateY(-1px); opacity: .92; }
        .btn:active { transform: translateY(0); }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color: #fff;
            box-shadow: 0 4px 20px rgba(79,142,247,.35);
        }
        .btn-secondary {
            background: var(--surface2);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .btn-danger {
            background: rgba(239,68,68,.15);
            color: var(--danger);
            border: 1px solid rgba(239,68,68,.3);
        }

        /* ── Badge ────────────────────────────────────────────────────────── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .5px;
            text-transform: uppercase;
        }
        .badge-danger  { background: rgba(239,68,68,.15);  color: var(--danger); }
        .badge-warning { background: rgba(245,158,11,.15); color: var(--warning); }
        .badge-success { background: rgba(34,197,94,.15);  color: var(--success); }
        .badge-accent  { background: rgba(79,142,247,.15); color: var(--accent);  }

        /* ── Alerts ───────────────────────────────────────────────────────── */
        .alert-error {
            background: rgba(239,68,68,.12);
            border: 1px solid rgba(239,68,68,.3);
            border-radius: 10px;
            padding: 14px 18px;
            color: #fca5a5;
            margin-bottom: 20px;
        }

        /* ── Responsive ───────────────────────────────────────────────────── */
        .mobile-nav {
            display: none;
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: var(--surface);
            border-top: 1px solid var(--border);
            padding: 12px 20px;
            z-index: 1000;
            justify-content: space-around;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
        }
        .mobile-nav a, .mobile-nav button {
            display: flex; flex-direction: column; align-items: center; gap: 4px;
            color: var(--muted); text-decoration: none; font-size: 0.7rem; font-weight: 600;
            background: none; border: none; cursor: pointer; font-family: inherit; padding: 0;
        }
        .mobile-nav a.active { color: var(--accent); }
        .mobile-nav .icon { font-size: 1.3rem; }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { padding: 24px 20px 80px 20px; } /* Extra padding for bottom bar */
            .mobile-nav { display: flex; }
        }
    </style>

    @stack('styles')
    <script>
        // Set theme early to avoid flash
        const savedTheme = localStorage.getItem('app-theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🛣️</div>
        <div class="logo-text">Road <span>Damage</span><br>Detection</div>
    </div>

    <div class="nav-label">Menu</div>

    <a href="{{ route('upload') }}"    class="nav-item {{ request()->routeIs('upload')    ? 'active' : '' }}">
        <span class="nav-icon">📷</span> Detect Damage
    </a>
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        @auth
        <a href="{{ route('admin.reports') }}" class="nav-item {{ request()->routeIs('admin.reports') ? 'active' : '' }}">
            <span class="nav-icon">📋</span> Kelola Laporan
        </a>
        @endauth

    <div style="margin-top: auto; border-top: 1px solid var(--border); padding-top: 16px;">
        @auth
        <div style="padding: 0 4px 12px; font-size:.82rem; color:var(--muted); display:flex; align-items:center; gap:8px;">
            <span style="font-size:1.1rem;">👤</span>
            <div>
                <div style="color:var(--text); font-weight:600;">{{ Auth::user()->name }}</div>
                <div style="font-size:.73rem;">{{ Auth::user()->email }}</div>
            </div>
        </div>
        @endauth

        <button id="theme-toggle" class="nav-item" style="width: 100%; border: none; background: transparent; cursor: pointer; text-align: left; padding: 10px 12px; font-family: inherit;">
            <span class="nav-icon" id="theme-icon">☀️</span> <span id="theme-text">Light Mode</span>
        </button>

        @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-item" style="width: 100%; border: none; background: transparent; cursor: pointer; text-align: left; padding: 10px 12px; font-family: inherit; color: var(--danger);">
                <span class="nav-icon">🚪</span> Logout
            </button>
        </form>
        @endauth
    </div>
</aside>

<main class="main">
    @guest
    <div style="display: flex; justify-content: flex-end; gap: 12px; margin-bottom: 24px;">
        <a href="{{ route('login') }}" class="btn btn-secondary">Login</a>
        <a href="{{ route('register') }}" class="btn btn-primary">Register</a>
    </div>
    @endguest

    @yield('content')
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@stack('scripts')
<script>
    const themeToggle = document.getElementById('theme-toggle');
    const themeIcon = document.getElementById('theme-icon');
    const themeText = document.getElementById('theme-text');

    function updateThemeUI(theme) {
        if (theme === 'light') {
            themeIcon.textContent = '🌙';
            themeText.textContent = 'Dark Mode';
        } else {
            themeIcon.textContent = '☀️';
            themeText.textContent = 'Light Mode';
        }
    }

    const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    if(themeToggle) updateThemeUI(currentTheme);

    if(themeToggle) {
        themeToggle.addEventListener('click', () => {
            const theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('app-theme', theme);
            updateThemeUI(theme);
        });
    }
</script>

{{-- Mobile Bottom Navigation --}}
<nav class="mobile-nav">
    <a href="{{ route('upload') }}" class="{{ request()->routeIs('upload') ? 'active' : '' }}">
        <span class="icon">📷</span>
        <span>Detect</span>
    </a>
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <span class="icon">📊</span>
        <span>Dashboard</span>
    </a>
    
    @auth
    <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports') ? 'active' : '' }}">
        <span class="icon">📋</span>
        <span>Kelola</span>
    </a>
    <form method="POST" action="{{ route('logout') }}" style="margin: 0; display: flex;">
        @csrf
        <button type="submit" style="color: var(--danger);">
            <span class="icon">🚪</span>
            <span>Logout</span>
        </button>
    </form>
    @endauth

    @guest
    <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">
        <span class="icon">🔑</span>
        <span>Login</span>
    </a>
    @endguest
</nav>

</body>
</html>
