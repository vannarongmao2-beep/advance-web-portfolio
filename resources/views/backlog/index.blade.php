@extends('layouts.app')

@section('title', 'Backlog & Sprints')
@section('topbar_context', $activeSprint ? $activeSprint->name.' Active · '.$plannedSprints->count().' Planned' : 'Backlog')

@section('content')
    <div class="flex items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-2xl font-semibold text-[#181C1C]">{{ $project->isLite() ? 'Product Backlog' : 'Backlog & Sprints' }}</h1>
            <p class="text-sm text-[#3E4947] mt-1">Prioritize work items{{ $project->isLite() ? '.' : ', validate sprint readiness, and manage active cycles.' }}</p>
        </div>
        <button type="button" onclick="document.getElementById('new-item-panel').classList.toggle('hidden')"
                class="px-3.5 py-2 rounded-lg bg-[#C5E6E1] hover:bg-[#b2ddd6] text-[#005C55] text-xs font-semibold transition">
            Create Work Item
        </button>
    </div>

    <div id="new-item-panel" class="hidden mb-6 bg-white rounded-xl border border-[#D9E5E2] p-5">
        <form method="POST" action="{{ route('backlog.items.store', $project) }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            @csrf
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Title</label>
                <input name="title" required class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Type</label>
                <select name="type" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                    <option value="story">Story</option>
                    <option value="task">Task</option>
                    <option value="bug">Bug</option>
                    <option value="epic">Epic</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Priority</label>
                <select name="priority" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="low">Low</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Points</label>
                <input name="points" type="number" min="1" value="3" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm font-mono-num">
            </div>
            <div>
                <button type="submit" class="w-full py-2 rounded-lg bg-[#005C55] text-white text-sm font-medium">Add Item</button>
            </div>
        </form>
    </div>

    @if (! $project->isLite())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            @if ($activeSprint)
                <div class="bg-white rounded-xl border border-[#D9E5E2] p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h2 class="font-display font-semibold text-base text-[#181C1C]">{{ $activeSprint->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#DCFCE7] text-[#14532D]">Active</span>
                        </div>
                        <p class="text-xs text-[#6E7977] font-mono-num mb-3">
                            {{ $activeSprint->start_date->format('M d') }} – {{ $activeSprint->end_date->format('M d') }} · {{ $activeSprint->committedPoints() }} pts committed
                        </p>
                        <p class="text-sm text-[#3E4947] mb-4">Only one sprint may be active per project. Completing moves unfinished items to next sprint or backlog.</p>
                    </div>
                    <div class="pt-3 border-t border-[#EBEFED] flex items-center justify-between gap-2">
                        <span class="text-xs font-mono-num text-[#3E4947]">
                            {{ $activeSprint->workItems->where('status.value', 'done')->count() }} / {{ $activeSprint->workItems->count() }} Done
                        </span>
                        @can('complete', $activeSprint)
                            <form method="POST" action="{{ route('sprints.complete', [$project, $activeSprint]) }}" class="flex items-center gap-2">
                                @csrf
                                @if ($plannedSprints->isNotEmpty())
                                    <select name="destination_sprint_id" class="text-xs rounded-lg border border-[#BDC9C6] px-2 py-1">
                                        <option value="">Move unfinished to Backlog</option>
                                        @foreach ($plannedSprints as $ps)
                                            <option value="{{ $ps->id }}">Move to {{ $ps->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#C5E6E1] hover:bg-[#b2ddd6] text-[#005C55] text-xs font-semibold">
                                    Complete Sprint
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endif

            @foreach ($plannedSprints as $sprint)
                @php($cl = $checklists[$sprint->id])
                <div class="bg-white rounded-xl border border-[#D9E5E2] p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h2 class="font-display font-semibold text-base text-[#181C1C]">{{ $sprint->name }} (Planned)</h2>
                            <span class="text-xs font-mono-num text-[#3E4947]">PM Capacity: {{ $cl['capacity_points'] }} pts</span>
                        </div>
                        <p class="text-xs text-[#6E7977] font-mono-num mb-3">
                            {{ $sprint->start_date->format('M d') }} – {{ $sprint->end_date->format('M d') }} · {{ $cl['committed_points'] }} pts selected
                        </p>

                        <div class="grid grid-cols-3 gap-2 bg-[#F1F4F3] rounded-lg p-3 mb-4 text-xs">
                            <div>
                                <div class="font-semibold {{ $cl['is_over_capacity'] ? 'text-[#B45309]' : 'text-[#15803D]' }}">
                                    {{ $cl['is_over_capacity'] ? '⚠ Over Capacity' : '✓ Capacity OK' }}
                                </div>
                                <div class="font-mono-num text-[#3E4947]">{{ $cl['committed_points'] }} / {{ $cl['capacity_points'] }} pts</div>
                            </div>
                            <div>
                                <div class="font-semibold {{ $cl['all_assigned'] ? 'text-[#15803D]' : 'text-[#B45309]' }}">
                                    {{ $cl['all_assigned'] ? '✓ Assignee Coverage' : '⚠ Unassigned' }}
                                </div>
                                <div class="text-[#3E4947]">{{ $cl['assigned_items'] }} / {{ $cl['total_items'] }} assigned</div>
                            </div>
                            <div>
                                <div class="font-semibold {{ $cl['has_goal'] ? 'text-[#15803D]' : 'text-[#B45309]' }}">
                                    {{ $cl['has_goal'] ? '✓ Sprint Goal Set' : '⚠ Missing Goal' }}
                                </div>
                                <div class="text-[#3E4947] truncate">{{ $sprint->goal ?: 'Add goal' }}</div>
                            </div>
                        </div>
                    </div>

                    @can('start', $sprint)
                        <form method="POST" action="{{ route('sprints.start', [$project, $sprint]) }}" class="flex items-center gap-2">
                            @csrf
                            <input name="over_capacity_note" type="text"
                                   placeholder="{{ $cl['is_over_capacity'] ? 'Required note when points exceed capacity...' : 'Optional start note...' }}"
                                   class="flex-1 px-3 py-1.5 rounded-lg border border-[#BDC9C6] text-xs">
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-xs font-medium shrink-0">
                                Start Sprint
                            </button>
                        </form>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif

    <div class="bg-white rounded-xl border border-[#D9E5E2] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#EBEFED] flex items-center justify-between">
            <h2 class="font-display font-semibold text-base text-[#181C1C]">Product Backlog (Ordered)</h2>
            <span class="text-xs text-[#6E7977]">Drag rows to save priority order</span>
        </div>

        <table class="w-full text-sm">
            <thead class="bg-[#F1F4F3] text-xs text-[#3E4947]">
                <tr>
                    <th class="w-8 px-3 py-2.5"></th>
                    <th class="px-3 py-2.5 text-left font-medium">Key</th>
                    <th class="px-3 py-2.5 text-left font-medium">Type</th>
                    <th class="px-3 py-2.5 text-left font-medium">Title &amp; Epic</th>
                    <th class="px-3 py-2.5 text-left font-medium">Priority</th>
                    <th class="px-3 py-2.5 text-left font-medium">Points</th>
                    <th class="px-3 py-2.5 text-left font-medium">Assignee</th>
                    <th class="px-3 py-2.5 text-left font-medium">Status</th>
                </tr>
            </thead>
            <tbody id="backlog-body" class="divide-y divide-[#EBEFED]">
                @foreach ($workItems as $item)
                    <tr draggable="true" data-id="{{ $item->id }}" class="hover:bg-[#F7FAF8] cursor-grab">
                        <td class="px-3 py-3 text-[#6E7977] select-none">⋮⋮</td>
                        <td class="px-3 py-3 font-mono-num text-xs font-semibold {{ $item->severity?->value === 's1' ? 'text-[#DC2626]' : 'text-[#005C55]' }}">
                            {{ $item->key }}
                        </td>
                        <td class="px-3 py-3">
                            @if ($item->type->value === 'bug')
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#FFDAD6] text-[#93000A]">
                                    Bug{{ $item->severity ? ' · '.$item->severity->shortLabel() : '' }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#C5E6E1] text-[#173532]">
                                    {{ $item->type->label() }}
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <div class="font-medium text-[#181C1C]">{{ $item->title }}</div>
                            @if ($item->epic)
                                <div class="text-xs text-[#6E7977]">Epic: {{ $item->epic->key }} · {{ $item->epic->title }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-xs font-medium">{{ $item->priority->label() }}</td>
                        <td class="px-3 py-3 font-mono-num text-xs">{{ $item->points ?? '—' }} {{ $item->points ? 'pts' : '' }}</td>
                        <td class="px-3 py-3 text-xs text-[#3E4947]">{{ $item->assignee?->name ?? 'Unassigned' }}</td>
                        <td class="px-3 py-3">
                            @if ($item->needs_triage)
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#FEF3C7] text-[#78350F]">Needs triage</span>
                            @elseif ($item->flagged_for_planning)
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#FFDBCE] text-[#552007]">Plan in 1d</span>
                            @elseif ($item->sprint)
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#EBEFED] text-[#181C1C]">{{ $item->sprint->name }}</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-[#F1F4F3] text-[#3E4947]">Backlog</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <script>
        (function () {
            const tbody = document.getElementById('backlog-body');
            if (!tbody) return;
            let dragged = null;

            tbody.querySelectorAll('tr').forEach(row => {
                row.addEventListener('dragstart', () => { dragged = row; row.classList.add('opacity-50'); });
                row.addEventListener('dragend', () => {
                    row.classList.remove('opacity-50');
                    const orderedIds = Array.from(tbody.querySelectorAll('tr')).map(r => parseInt(r.dataset.id, 10));
                    fetch('{{ route('backlog.reorder', $project) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ ordered_ids: orderedIds }),
                    });
                });
                row.addEventListener('dragover', e => {
                    e.preventDefault();
                    if (dragged && dragged !== row) {
                        const rect = row.getBoundingClientRect();
                        const after = (e.clientY - rect.top) > rect.height / 2;
                        tbody.insertBefore(dragged, after ? row.nextSibling : row);
                    }
                });
            });
        })();
    </script>
@endsection
