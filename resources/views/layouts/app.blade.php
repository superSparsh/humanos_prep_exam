<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · HumanOS Exam Prep Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="importmap">
    {
      "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"
      }
    }
    </script>
</head>
<body>
@php($user = auth()->user())
<div class="shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop lg:hidden" data-sidebar-close></div>

    <aside id="app-sidebar" class="sidebar hidden lg:flex lg:flex-col">
        <div class="sidebar-brand">
            <div class="sidebar-mark" aria-hidden="true">H</div>
            <div class="min-w-0">
                <div class="text-[0.65rem] font-semibold uppercase tracking-[0.06em] text-teal-200/70">HumanOS</div>
                <div class="truncate text-[0.9375rem] font-semibold leading-tight tracking-tight">Exam Prep Lab</div>
            </div>
            <button type="button" class="sidebar-close lg:hidden" id="sidebar-close" aria-label="Close menu" data-sidebar-close>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav flex-1 overflow-y-auto pb-4">
            <div class="nav-section">
                <div class="nav-section-label">Overview</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5Z"/></svg>
                    </span>
                    Dashboard
                </a>
            </div>

            @if($user->isAdmin())
                <div class="nav-section">
                    <div class="nav-section-label">Administration</div>
                    <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        Users
                    </a>
                    <a href="{{ route('admin.settings.edit') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.3.6.9 1 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg>
                        </span>
                        System Settings
                    </a>
                </div>
            @endif

            @if($user->canManageContent())
                <div class="nav-section">
                    <div class="nav-section-label">Content</div>
                    <a href="{{ route('admin.questions.index') }}" class="nav-link {{ request()->routeIs('admin.questions.index') || request()->routeIs('admin.questions.create') || request()->routeIs('admin.questions.edit') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11h6M9 15h4M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Z"/><path d="M14 3v6h6"/></svg>
                        </span>
                        Questions
                    </a>
                    <a href="{{ route('admin.questions.import') }}" class="nav-link {{ request()->routeIs('admin.questions.import*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v12m0 0 4-4m-4 4-4-4"/><path d="M5 19h14"/></svg>
                        </span>
                        Excel upload
                    </a>
                    <a href="{{ route('admin.quizzes.index') }}" class="nav-link {{ request()->routeIs('admin.quizzes.*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                        </span>
                        Quizzes
                    </a>
                    <a href="{{ route('admin.assets.index') }}" class="nav-link {{ request()->routeIs('admin.assets.*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5Z"/><path d="M12 22V12m0 0L3 8m9 4 9-4"/></svg>
                        </span>
                        3D Assets
                    </a>
                    <a href="{{ route('admin.analytics.index') }}" class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/></svg>
                        </span>
                        Analytics
                    </a>
                </div>
            @endif

            <div class="nav-section">
                {{-- Client: practice framing (was Exams) --}}
                <div class="nav-section-label">Practice</div>
                <a href="{{ route('student.practice.hub') }}" class="nav-link {{ request()->routeIs('student.practice.*') ? 'is-active' : '' }}">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    </span>
                    {{ $user->isStudent() ? 'Practice' : 'Preview practice' }}
                </a>
                <a href="{{ route('student.exams.index') }}" class="nav-link {{ request()->routeIs('student.exams.index') || request()->routeIs('student.exams.prepare') || request()->routeIs('student.exams.start') ? 'is-active' : '' }}">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    {{-- {{ $user->isStudent() ? 'Take Exams' : 'Preview Exams' }} --}}
                    Practice sets
                </a>
                @if($user->isStudent() || $user->canManageContent())
                    <a href="{{ route('student.exams.history') }}" class="nav-link {{ request()->routeIs('student.exams.history') || request()->routeIs('student.exams.result') ? 'is-active' : '' }}">
                        <span class="nav-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11h6M9 15h4"/><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Z"/><path d="M14 3v6h6"/></svg>
                        </span>
                        My Results
                    </a>
                @endif
            </div>
        </nav>

        <div class="sidebar-user mt-auto">
            <div class="flex items-center gap-3">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-white/10 text-sm font-semibold">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
                    <div class="truncate text-xs text-white/55">{{ $user->roleLabel() }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="btn-secondary w-full !border-white/10 !bg-white/8 !text-white hover:!bg-white/14">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="shell-main min-w-0">
        <header class="sticky top-0 z-20 border-b border-line bg-white/90 px-4 py-3.5 backdrop-blur-md lg:px-8">
            <div class="page-header">
                <div class="flex min-w-0 items-start gap-3">
                    <button type="button" class="mobile-nav-btn lg:hidden" id="sidebar-open" aria-label="Open menu">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-ink-soft">@yield('eyebrow', 'Workspace')</div>
                        <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                    </div>
                </div>
                <div class="page-actions">
                    @yield('actions')
                </div>
            </div>
        </header>

        <main class="px-4 py-6 lg:px-8 lg:py-8">
            @if(session('success'))
                <div class="flash-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="flash-error">
                    <ul class="list-disc pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script>
(() => {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open');
    if (!sidebar || !backdrop || !openBtn) return;

    const isMobile = () => window.matchMedia('(max-width: 1023px)').matches;

    const open = () => {
        sidebar.classList.remove('hidden');
        sidebar.classList.add('flex', 'flex-col', 'is-open');
        backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        openBtn.setAttribute('aria-expanded', 'true');
    };
    const close = () => {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
        openBtn.setAttribute('aria-expanded', 'false');
        window.setTimeout(() => {
            if (isMobile()) {
                sidebar.classList.add('hidden');
                sidebar.classList.remove('flex', 'flex-col');
            }
        }, 220);
    };

    openBtn.setAttribute('aria-expanded', 'false');
    openBtn.setAttribute('aria-controls', 'app-sidebar');
    openBtn.addEventListener('click', open);
    backdrop.addEventListener('click', close);
    document.querySelectorAll('[data-sidebar-close]').forEach((el) => el.addEventListener('click', close));
    sidebar.querySelectorAll('a.nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) close();
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            close();
        }
    });
    window.addEventListener('resize', () => {
        if (!isMobile()) {
            sidebar.classList.remove('hidden', 'is-open');
            sidebar.classList.add('flex', 'flex-col');
            backdrop.classList.remove('is-open');
            document.body.style.overflow = '';
            openBtn.setAttribute('aria-expanded', 'false');
        } else if (!sidebar.classList.contains('is-open')) {
            sidebar.classList.add('hidden');
            sidebar.classList.remove('flex', 'flex-col');
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
