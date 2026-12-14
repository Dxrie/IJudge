<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CodeJudge' }} — CodeJudge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --bg: #0A0A0B;
            --surface-1: #121214;
            --surface-2: #1A1A1E;
            --surface-3: #242429;
            --border: #222226;
            --border-strong: #323238;
            --primary: #FF6B00;
            --primary-hover: #FF8533;
            --primary-active: #E05E00;
            --primary-muted: rgba(255, 107, 0, 0.12);
            --primary-border: rgba(255, 107, 0, 0.35);
            --text: #F4F4F5;
            --text-secondary: #A1A1AA;
            --text-muted: #71717A;
            --easy: #00B8A3;
            --medium: #FFA116;
            --hard: #FF375F;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: var(--bg); color: var(--text); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; font-size: 14px; }
        body { min-height: 100vh; }
        a { color: inherit; text-decoration: none; }
        .font-mono, code, pre, .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
        .tabular { font-variant-numeric: tabular-nums; }
        /* Scrollbars */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #2A2A30; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #3F3F46; }

        .btn-primary {
            background: var(--primary); color: #FFFFFF; font-weight: 600; font-size: 13px;
            padding: 7px 14px; border-radius: 4px; border: 1px solid var(--primary);
            cursor: pointer; transition: background 120ms cubic-bezier(0.2,0,0,1), border-color 120ms cubic-bezier(0.2,0,0,1);
            display: inline-flex; align-items: center; gap: 6px; line-height: 1.2; white-space: nowrap;
        }
        .btn-primary:hover { background: var(--primary-hover); border-color: var(--primary-hover); }
        .btn-primary:active { background: var(--primary-active); }
        .btn-secondary {
            background: #1A1A1E; color: #E4E4E7; font-weight: 500; font-size: 13px;
            padding: 7px 14px; border-radius: 4px; border: 1px solid #323238;
            cursor: pointer; transition: all 120ms cubic-bezier(0.2,0,0,1);
            display: inline-flex; align-items: center; gap: 6px; line-height: 1.2; white-space: nowrap;
        }
        .btn-secondary:hover { background: #222227; border-color: #52525B; }
        .btn-ghost {
            background: transparent; color: #A1A1AA; font-weight: 500; font-size: 13px;
            padding: 6px 10px; border-radius: 4px; border: 1px solid transparent;
            cursor: pointer; transition: all 120ms cubic-bezier(0.2,0,0,1);
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-ghost:hover { color: #F4F4F5; background: #1A1A1E; }
        .btn-danger {
            background: rgba(239,68,68,0.12); color: #EF4444; font-weight: 500; font-size: 13px;
            padding: 7px 14px; border-radius: 4px; border: 1px solid rgba(239,68,68,0.3);
            cursor: pointer; transition: all 120ms cubic-bezier(0.2,0,0,1);
        }
        .btn-danger:hover { background: rgba(239,68,68,0.2); }

        .input, input[type="text"], input[type="email"], input[type="password"], input[type="number"], select, textarea {
            background: #0E0E10; border: 1px solid #2A2A30; color: #F4F4F5;
            border-radius: 4px; padding: 9px 12px; font-size: 13px; font-family: inherit;
            outline: none; transition: border-color 120ms cubic-bezier(0.2,0,0,1), box-shadow 120ms cubic-bezier(0.2,0,0,1);
            width: 100%;
        }
        .input:focus, input:focus, select:focus, textarea:focus {
            border-color: #FF6B00; box-shadow: 0 0 0 2px rgba(255, 107, 0, 0.2);
        }
        label { display: block; font-size: 12px; font-weight: 500; color: #A1A1AA; margin-bottom: 6px; }
        .panel {
            background: var(--surface-1); border: 1px solid var(--border); border-radius: 6px;
        }
        .panel-header {
            background: #161619; border-bottom: 1px solid var(--border);
            padding: 0 16px; height: 44px; display: flex; align-items: center; justify-content: space-between;
            border-radius: 6px 6px 0 0;
        }
        .panel-body { padding: 16px; }
        .muted { color: var(--text-muted); }
        .secondary { color: var(--text-secondary); }
        .pill {
            display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px;
            font-size: 12px; font-weight: 500; border: 1px solid transparent; font-family: 'JetBrains Mono', monospace;
        }
        .nav-link {
            color: #A1A1AA; font-size: 13px; font-weight: 500; padding: 6px 10px; border-radius: 4px;
            transition: all 120ms cubic-bezier(0.2,0,0,1);
        }
        .nav-link:hover { color: #F4F4F5; background: #1A1A1E; }
        .nav-link.active { color: #F4F4F5; background: #1A1A1E; }
        .flash {
            padding: 10px 14px; border-radius: 4px; font-size: 13px; margin-bottom: 16px; border: 1px solid;
        }
        .flash-success { background: rgba(34,197,94,0.1); color: #4ADE80; border-color: rgba(34,197,94,0.3); }
        .flash-error { background: rgba(239,68,68,0.1); color: #F87171; border-color: rgba(239,68,68,0.3); }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th {
            text-align: left; padding: 10px 14px; font-size: 12px; font-weight: 500; color: #71717A;
            border-bottom: 1px solid #222226; background: #161619; white-space: nowrap;
        }
        table.data-table td {
            padding: 10px 14px; font-size: 13px; border-bottom: 1px solid #1C1C20; vertical-align: middle;
        }
        table.data-table tr:hover td { background: #161619; }
        .verdict {
            display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 4px;
            font-size: 12px; font-weight: 600; font-family: 'JetBrains Mono', monospace; border: 1px solid transparent;
        }
        .empty-state { padding: 48px 24px; text-align: center; color: #71717A; }
        .empty-state .empty-title { color: #A1A1AA; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
    </style>
    @stack('head')
</head>
<body class="{{ $bodyClass ?? '' }}">
    @unless($hideNav ?? false)
    <nav style="height:48px; border-bottom:1px solid #222226; background:#0A0A0B; display:flex; align-items:center; justify-content:space-between; padding:0 16px; position:sticky; top:0; z-index:40;">
        <div style="display:flex; align-items:center; gap:18px; min-width:0;">
            <a href="{{ route('problems.index') }}" style="display:flex; align-items:center; gap:10px; color:#F4F4F5; font-weight:700; font-size:14px; letter-spacing:-0.01em;">
                <span style="width:22px; height:22px; display:inline-flex; align-items:center; justify-content:center; border:1px solid #FF6B00; color:#FF6B00; border-radius:4px; font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:700;">&lt;/&gt;</span>
                <span>CodeJudge</span>
            </a>
            @auth
                <div style="display:flex; align-items:center; gap:4px;">
                    <a class="nav-link {{ request()->routeIs('problems.*') ? 'active' : '' }}" href="{{ route('problems.index') }}">Problems</a>
                    <a class="nav-link {{ request()->routeIs('submissions.*') ? 'active' : '' }}" href="{{ route('submissions.index') }}">Submissions</a>
                    @if(auth()->user()->is_admin)
                        <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.problems.index') }}">Admin</a>
                    @endif
                </div>
            @endauth
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
            @auth
                <span style="font-size:12px; color:#71717A; font-family:'JetBrains Mono',monospace;">{{ auth()->user()->name }}</span>
                @if(auth()->user()->is_admin)
                    <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:rgba(255,107,0,0.12); color:#FF8533; border:1px solid rgba(255,107,0,0.35); font-weight:600; letter-spacing:0.02em;">ADMIN</span>
                @endif
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-ghost" style="padding:6px 8px;">Logout</button>
                </form>
            @else
                <a class="btn-primary" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </nav>
    @endunless

    <main class="{{ $mainClass ?? '' }}">
        @if(session('status'))
            <div class="flash flash-success">{{ session('status') }}</div>
        @endif
        @if($errors->any() && ($showErrors ?? true))
            <div class="flash flash-error">
                {{ $errors->first() }}
            </div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
