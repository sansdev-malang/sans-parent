<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code', 'Error') — @yield('title', 'Terjadi Kesalahan') | {{ config('app.name', 'SAANS Parent') }}</title>
    <script>
        (function () {
            try {
                const stored = window.localStorage ? window.localStorage.getItem('appearance') : null;
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || ((!stored || stored === 'system') && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (_) {
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.classList.add('dark');
                }
            }
        })();
    </script>
    <style>
        :root {
            color-scheme: light;
            --bg-page: #f4f7f5;
            --bg-card: #ffffff;
            --bg-subtle: #f8faf9;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-card: rgba(15, 23, 42, 0.08);
            --border-subtle: rgba(15, 23, 42, 0.08);
            --btn-sec-bg: #f1f5f9;
            --btn-sec-hover: #e2e8f0;
            --btn-sec-text: #334155;
            --accent: #009846;
            --accent-hover: #007d3a;
            --tone-bg: rgba(244, 63, 94, 0.1);
            --tone-text: #e11d48;
            --tone-border: rgba(244, 63, 94, 0.22);
        }
        html.dark {
            color-scheme: dark;
            --bg-page: #0b0f0d;
            --bg-card: #121815;
            --bg-subtle: #18201c;
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-card: rgba(255, 255, 255, 0.12);
            --border-subtle: rgba(255, 255, 255, 0.1);
            --btn-sec-bg: rgba(255, 255, 255, 0.08);
            --btn-sec-hover: rgba(255, 255, 255, 0.14);
            --btn-sec-text: #e2e8f0;
            --tone-bg: rgba(244, 63, 94, 0.16);
            --tone-text: #fda4af;
            --tone-border: rgba(244, 63, 94, 0.3);
        }
        html[data-tone="amber"] {
            --tone-bg: rgba(245, 158, 11, 0.12);
            --tone-text: #d97706;
            --tone-border: rgba(245, 158, 11, 0.25);
        }
        html.dark[data-tone="amber"] {
            --tone-bg: rgba(245, 158, 11, 0.16);
            --tone-text: #fcd34d;
            --tone-border: rgba(245, 158, 11, 0.3);
        }
        html[data-tone="slate"] {
            --tone-bg: rgba(100, 116, 139, 0.12);
            --tone-text: #475569;
            --tone-border: rgba(100, 116, 139, 0.24);
        }
        html.dark[data-tone="slate"] {
            --tone-bg: rgba(148, 163, 184, 0.16);
            --tone-text: #cbd5e1;
            --tone-border: rgba(148, 163, 184, 0.28);
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-page);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
        }
        body.is-embedded {
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 0;
        }
        .shell {
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        body.is-embedded .shell {
            min-height: 100%;
            padding: 0;
        }
        .card {
            position: relative;
            width: 100%;
            max-width: 29rem;
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 1.25rem;
            box-shadow: 0 20px 45px -16px rgba(15, 23, 42, 0.18);
            overflow: hidden;
        }
        body.is-embedded .card {
            max-width: none;
            height: 100%;
            min-height: 100vh;
            border: 1px solid var(--border-card);
            border-radius: 1.25rem;
            box-shadow: none;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .accent-bar {
            height: 4px;
            width: 100%;
            background: linear-gradient(90deg, #009846 0%, #10b981 55%, #0ea5e9 100%);
        }
        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 1rem 1.25rem 0.75rem 1.25rem;
            border-bottom: 1px solid var(--border-subtle);
        }
        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: var(--text-secondary);
        }
        .brand-dot {
            width: 0.5rem;
            height: 0.5rem;
            border-radius: 9999px;
            background: var(--accent);
        }
        .close-x {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            border-radius: 9999px;
            border: 1px solid var(--border-subtle);
            background: var(--btn-sec-bg);
            color: var(--btn-sec-text);
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }
        .close-x:hover {
            background: var(--btn-sec-hover);
        }
        .close-x:active {
            transform: scale(0.95);
        }
        .card-body {
            padding: 1.5rem 1.35rem 1.25rem 1.35rem;
            text-align: center;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .icon-wrap {
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 1rem;
            background: var(--tone-bg);
            color: var(--tone-text);
            border: 1px solid var(--tone-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.85rem;
        }
        .code-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            background: var(--tone-bg);
            color: var(--tone-text);
            border: 1px solid var(--tone-border);
            margin-bottom: 0.6rem;
        }
        h1 {
            margin: 0 0 0.5rem 0;
            font-size: 1.15rem;
            line-height: 1.35;
            font-weight: 800;
            color: var(--text-primary);
        }
        .message-box {
            width: 100%;
            margin-top: 0.25rem;
            padding: 0.85rem 1rem;
            border-radius: 0.85rem;
            background: var(--bg-subtle);
            border: 1px solid var(--border-subtle);
            font-size: 0.875rem;
            line-height: 1.55;
            color: var(--text-secondary);
            word-break: break-word;
        }
        .card-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.9rem 1.25rem 1.2rem 1.25rem;
            border-top: 1px solid var(--border-subtle);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.6rem 1.05rem;
            border-radius: 0.75rem;
            font-size: 0.8125rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }
        .btn:active {
            transform: scale(0.98);
        }
        .btn-primary {
            background: var(--accent);
            color: #ffffff;
        }
        .btn-primary:hover {
            background: var(--accent-hover);
        }
        .btn-secondary {
            background: var(--btn-sec-bg);
            color: var(--btn-sec-text);
            border-color: var(--border-subtle);
        }
        .btn-secondary:hover {
            background: var(--btn-sec-hover);
        }
        .embedded-only {
            display: none;
        }
        body.is-embedded .embedded-only {
            display: inline-flex;
        }
        body.is-embedded .standalone-only {
            display: none;
        }
    </style>
    <script>
        (function () {
            const tone = '@yield("tone", "rose")';
            if (tone) {
                document.documentElement.setAttribute('data-tone', tone);
            }
        })();
    </script>
</head>
<body>
    <script>
        const isEmbedded = (function () {
            try { return window.self !== window.top; } catch (_) { return true; }
        })();
        if (isEmbedded) {
            document.body.classList.add('is-embedded');
        }
    </script>

    <main class="shell">
        <section class="card" role="alertdialog" aria-labelledby="error-title" aria-describedby="error-desc">
            <div>
                <div class="accent-bar"></div>
                <header class="card-head">
                    <div class="brand-pill">
                        <span class="brand-dot"></span>
                        <span>{{ config('app.name', 'SAANS Parent') }}</span>
                    </div>
                    <button type="button" class="close-x" onclick="handleCloseOrBack()" title="Tutup" aria-label="Tutup pemberitahuan error">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </header>
            </div>

            <div class="card-body">
                <div class="icon-wrap">
                    @yield('icon')
                </div>
                <div class="code-badge">Kode Error @yield('code', 'Error')</div>
                <h1 id="error-title">@yield('title', 'Terjadi Kesalahan')</h1>
                <div id="error-desc" class="message-box">
                    @yield('message', 'Permintaan tidak dapat diproses saat ini.')
                </div>
            </div>

            <footer class="card-foot">
                <button type="button" class="btn btn-primary embedded-only" onclick="closeErrorDialog()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                    </svg>
                    <span>Tutup</span>
                </button>
                <button type="button" class="btn btn-secondary standalone-only" onclick="goBackOrHome()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                    </svg>
                    <span>Kembali</span>
                </button>
                @hasSection('show_reload')
                    <button type="button" class="btn btn-secondary" onclick="reloadPage()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>
                        </svg>
                        <span>Muat Ulang</span>
                    </button>
                @endif
                <a href="{{ url('/') }}" target="_top" class="btn btn-secondary">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    </svg>
                    <span>Beranda</span>
                </a>
            </footer>
        </section>
    </main>

    <script>
        function closeErrorDialog() {
            if (isEmbedded) {
                try {
                    window.parent.postMessage({ type: 'sans-close-error-dialog' }, '*');
                } catch (_) {}
                return;
            }
            goBackOrHome();
        }

        function goBackOrHome() {
            if (window.history.length > 1) {
                window.history.back();
                return;
            }
            window.location.href = @json(url('/'));
        }

        function handleCloseOrBack() {
            if (isEmbedded) {
                closeErrorDialog();
            } else {
                goBackOrHome();
            }
        }

        function reloadPage() {
            if (isEmbedded) {
                try {
                    window.top.location.reload();
                    return;
                } catch (_) {}
            }
            window.location.reload();
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isEmbedded) {
                closeErrorDialog();
            }
        });

        window.addEventListener('message', function (event) {
            if (event.data && event.data.type === 'sans-sync-theme') {
                document.documentElement.classList.toggle('dark', Boolean(event.data.isDark));
            }
        });

        if (isEmbedded) {
            try {
                window.parent.postMessage({ type: 'sans-error-dialog-ready' }, '*');
            } catch (_) {}
        }
    </script>
</body>
</html>
