<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="https://unpkg.com/lucide@latest" defer></script>
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="flex min-h-screen">
        @auth
            <aside class="hidden w-64 border-r border-slate-200 bg-white lg:block">
                <div class="border-b border-slate-200 px-5 py-4">
                    <div class="text-sm font-semibold uppercase tracking-wide text-slate-500">Gov Monitor</div>
                    <div class="mt-1 text-lg font-bold">{{ config('app.name') }}</div>
                </div>
                <nav class="space-y-1 px-3 py-4 text-sm">
                    @php
                        $links = [
                            ['route' => 'dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
                            ['route' => 'startups.index', 'icon' => 'building-2', 'label' => 'Startups'],
                            ['route' => 'ipr.index', 'icon' => 'badge-check', 'label' => 'IPR'],
                            ['route' => 'innovation.index', 'icon' => 'lightbulb', 'label' => 'Innovation'],
                            ['route' => 'milestones.index', 'icon' => 'list-checks', 'label' => 'Milestones'],
                            ['route' => 'documents.index', 'icon' => 'file-lock-2', 'label' => 'Documents'],
                            ['route' => 'grants.index', 'icon' => 'indian-rupee', 'label' => 'Grants'],
                            ['route' => 'ingestion.index', 'icon' => 'activity', 'label' => 'Ingestion'],
                            ['route' => 'reports.index', 'icon' => 'download', 'label' => 'Reports'],
                        ];
                    @endphp
                    @foreach ($links as $link)
                        <a href="{{ route($link['route']) }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ request()->routeIs($link['route']) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <i data-lucide="{{ $link['icon'] }}" class="h-4 w-4"></i>
                            <span>{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </aside>
        @endauth

        <main class="flex min-w-0 flex-1 flex-col">
            @auth
                <header class="border-b border-slate-200 bg-white">
                    <div class="flex items-center justify-between px-4 py-3 lg:px-8">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ auth()->user()->department }}</div>
                            <h1 class="text-xl font-semibold">@yield('title', 'Dashboard')</h1>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                                <i data-lucide="log-out" class="h-4 w-4"></i>
                                Sign out
                            </button>
                        </form>
                    </div>
                </header>
            @endauth

            <div class="@auth px-4 py-6 lg:px-8 @else min-h-screen @endauth">
                @if (session('status'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    @livewireScripts
    <script>
        window.addEventListener('load', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
