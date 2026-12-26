@extends('layouts.app')

@section('title', 'Sprint Board')
@section('topbar_context', $activeSprint ? $activeSprint->name.' · '.$activeSprint->start_date->format('M d').' – '.$activeSprint->end_date->format('M d') : 'No active sprint')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h1 class="font-display text-2xl font-semibold text-[#181C1C]">
                {{ $activeSprint ? $activeSprint->name.' Board' : $project->name.' Board' }}
            </h1>
            <p class="text-sm text-[#3E4947] mt-0.5">
                {{ $activeSprint?->goal ?: 'No active sprint. Plan items in Backlog to start.' }}
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs font-medium">
            <a href="{{ route('board.index', [$project, 'filter' => 'all']) }}"
               class="px-3 py-1.5 rounded-full transition {{ $filter === 'all' ? 'bg-[#005C55] text-white' : 'bg-[#EBEFED] text-[#3E4947] hover:bg-[#D9E5E2]' }}">
                All Items ({{ $allItems->count() }})
            </a>
            <a href="{{ route('board.index', [$project, 'filter' => 'blocked']) }}"
               class="px-3 py-1.5 rounded-full transition {{ $filter === 'blocked' ? 'bg-[#DC2626] text-white' : 'bg-[#EBEFED] text-[#3E4947] hover:bg-[#D9E5E2]' }}">
                Blocked ({{ $allItems->where('is_blocked', true)->count() }})
            </a>
            <a href="{{ route('board.index', [$project, 'filter' => 's1']) }}"
               class="px-3 py-1.5 rounded-full transition {{ $filter === 's1' ? 'bg-[#DC2626] text-white' : 'bg-[#EBEFED] text-[#3E4947] hover:bg-[#D9E5E2]' }}">
                S1 Bugs ({{ $allItems->filter(fn ($i) => $i->type->value === 'bug' && $i->severity?->value === 's1')->count() }})
            </a>
        </div>
    </div>

    @if (count($warnings) > 0)
        <div class="mb-6 bg-[#FEF2F2] border border-[#FECACA] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="font-display font-semibold text-sm text-[#991B1B]">Attention Feed</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#DC2626] text-white">
                        {{ count($warnings) }} Active {{ count($warnings) === 1 ? 'Warning' : 'Warnings' }}
                    </span>
                </div>
                <span class="text-[11px] text-[#7F1D1D]">Auto-detected from board &amp; triage rules</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach ($warnings as $w)
                    <div class="bg-white rounded-lg border border-[#FCA5A5] p-3">
                        <div class="text-xs font-semibold text-[#991B1B] mb-1">{{ $w['title'] }}</div>
                        <div class="text-xs text-[#3E4947]">{{ $w['detail'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
        @foreach ($columns as $colKey => $col)
            @php
                $isOverLimit = $col['limit'] !== null && $col['count'] > $col['limit'];
                $nextStatus = match ($colKey) {
                    'todo' => 'in_progress',
                    'in_progress' => 'review',
                    'review' => 'done',
                    default => null,
                };
            @endphp
            <div class="rounded-xl p-3 {{ $isOverLimit ? 'bg-[#FEF2F2] border-2 border-[#DC2626]' : 'bg-[#F1F4F3]' }}">
                <div class="flex items-center justify-between px-1 mb-3">
                    <h2 class="font-display font-semibold text-sm {{ $isOverLimit ? 'text-[#991B1B]' : 'text-[#181C1C]' }}">
                        {{ $col['status']->label() }}
                    </h2>
                    <span class="px-2 py-0.5 rounded-full text-xs font-mono-num font-semibold {{ $isOverLimit ? 'bg-[#DC2626] text-white' : 'bg-[#E0E3E1] text-[#3E4947]' }}">
                        {{ $col['limit'] !== null ? $col['count'].' / '.$col['limit'] : $col['count'] }}
                    </span>
                </div>

                <div class="space-y-3">
                    @foreach ($col['items'] as $item)
                        <div class="bg-white rounded-xl p-3.5 border {{ $item->is_blocked || $item->severity?->value === 's1' ? 'border-[#DC2626]' : 'border-[#D9E5E2]' }}">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-mono-num text-xs font-semibold {{ $item->severity?->value === 's1' ? 'text-[#DC2626]' : 'text-[#005C55]' }}">
                                        {{ $item->key }}
                                    </span>
                                    @if ($item->is_blocked)
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#FFDAD6] text-[#93000A]">
                                            Blocked · {{ $item->blockedWorkingDays() }}d
                                        </span>
                                    @elseif ($item->severity?->value === 's1')
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#FFDAD6] text-[#93000A]">S1 Bug</span>
                                    @elseif ($colKey === 'done')
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#DCFCE7] text-[#14532D]">Done</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-[#EBEFED] text-[#3E4947]">{{ $item->type->label() }}</span>
                                    @endif
                                </div>
                                <span class="font-mono-num text-[11px] text-[#6E7977]">{{ $item->workingDayAge() }}d</span>
                            </div>

                            <h3 class="text-sm font-medium text-[#181C1C] leading-snug mb-2">{{ $item->title }}</h3>

                            @if ($item->is_blocked)
                                <div class="text-[11px] text-[#991B1B] bg-[#FEF2F2] rounded-lg px-2 py-1.5 mb-2">
                                    Reason: {{ $item->blocked_reason }} · Owner: {{ $item->blockedOwner?->name ?? 'Unassigned' }}
                                </div>
                            @endif

                            <div class="flex items-center justify-between text-xs text-[#6E7977] pt-2 border-t border-[#EBEFED]">
                                <span class="font-mono-num">
                                    {{ $item->points ?? 0 }} pts · {{ $item->assignee?->initials() ?? '—' }}
                                </span>

                                @if ($colKey === 'done')
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono-num text-[11px]">Reopened: {{ $item->reopened_count }}</span>
                                        <form method="POST" action="{{ route('board.move', [$project, $item]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="in_progress">
                                            <button type="submit" class="text-[11px] font-medium text-[#005C55] hover:underline">Reopen</button>
                                        </form>
                                    </div>
                                @elseif ($nextStatus)
                                    <form method="POST" action="{{ route('board.move', [$project, $item]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $nextStatus }}">
                                        <button type="submit" class="text-xs font-semibold text-[#005C55] hover:underline">Move →</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endsection
