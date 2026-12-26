<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Relay') — Project Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Outfit:wght@500;600;700&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7FAF8] text-[#181C1C] antialiased">
    @php
        $navProject = $project ?? null;
        if (! $navProject && auth()->check()) {
            $q = \App\Models\Project::query()->orderBy('id');
            if (! auth()->user()->role->seesAllProjects()) {
                $q->whereHas('members', fn ($m) => $m->where('users.id', auth()->id()));
            }
            $navProject = $q->first();
        }
    @endphp
    <div class="flex min-h-screen">
        <!-- Fixed Left Rail (224px) -->
        <aside class="w-56 shrink-0 border-r border-[#D9E5E2] bg-[#F1F4F3] flex flex-col justify-between">
            <div>
                <div class="h-14 px-5 flex items-center gap-2.5 border-b border-[#D9E5E2]">
                    <div class="w-7 h-7 rounded-lg bg-[#005C55] text-white flex items-center justify-center font-display font-bold text-sm">R</div>
                    <span class="font-display font-bold text-lg tracking-tight text-[#181C1C]">Relay</span>
                </div>

                <nav class="p-3 space-y-1 text-sm font-medium">
                    @if ($navProject)
                        <a href="{{ route('board.index', $navProject) }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('board.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                            <span>Sprint Board</span>
                        </a>
                        @if (! $navProject->isLite())
                            <a href="{{ route('backlog.index', $navProject) }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('backlog.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                                <span>Backlog &amp; Sprints</span>
                            </a>
                        @else
                            <a href="{{ route('backlog.index', $navProject) }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('backlog.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                                <span>Backlog</span>
                            </a>
                        @endif
                        <a href="{{ route('bugs.create', $navProject) }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('bugs.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                            <span>Bug Triage</span>
                        </a>
                        <a href="{{ route('risks.index', $navProject) }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('risks.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                            <span>Risk Log</span>
                        </a>
                    @endif
                    <a href="{{ route('projects.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('projects.*') ? 'bg-[#C5E6E1] text-[#005C55]' : 'text-[#3E4947] hover:bg-[#E5E9E7]' }}">
                        <span>Projects &amp; Profiles</span>
                    </a>
                </nav>
            </div>

            @auth
                <div class="p-4 border-t border-[#D9E5E2] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[#005C55] text-white flex items-center justify-center text-xs font-semibold shrink-0">
                            {{ auth()->user()->initials() }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-[#181C1C] truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-[#3E4947] truncate">{{ auth()->user()->role->label() }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-[11px] font-medium text-[#3E4947] hover:text-[#DC2626] transition">Out</button>
                    </form>
                </div>
            @endauth
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Context Bar (56px) -->
            <header class="h-14 bg-white border-b border-[#D9E5E2] px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($navProject)
                        <span class="font-mono-num text-xs font-semibold text-[#005C55]">{{ $navProject->key }}</span>
                        <span class="font-display font-semibold text-sm text-[#181C1C] truncate">{{ $navProject->name }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#C5E6E1] text-[#173532]">
                            {{ $navProject->profile->label() }}
                        </span>
                    @endif
                    <span class="text-xs text-[#6E7977] truncate">@yield('topbar_context')</span>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    @if ($navProject)
                        <a href="{{ route('bugs.create', $navProject) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-xs font-medium transition">
                            <span>+ Log Bug Report</span>
                        </a>
                    @endif
                </div>
            </header>

            <main class="flex-1 p-6 max-w-[1400px] w-full mx-auto">
                @if (session('status'))
                    <div class="mb-4 px-4 py-2.5 rounded-lg bg-[#DCFCE7] text-[#14532D] text-sm font-medium">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 px-4 py-3 rounded-lg bg-[#FFDAD6] text-[#93000A] text-sm">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
