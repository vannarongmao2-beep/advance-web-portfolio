@extends('layouts.app')

@section('title', 'Risk Log')
@section('topbar_context', '5×5 Probability × Impact Heat Map')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-[#181C1C]">Risk Log &amp; 5×5 Heat Map</h1>
        <p class="text-sm text-[#3E4947] mt-1">Track probability × impact exposure for {{ $project->name }}.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#D9E5E2] p-5">
            <h2 class="font-display font-semibold text-base text-[#181C1C] mb-4">Probability × Impact Matrix</h2>
            <div class="grid grid-cols-6 gap-1.5 text-xs">
                <div></div>
                @for ($impact = 1; $impact <= 5; $impact++)
                    <div class="text-center font-mono-num text-[#6E7977] font-medium">I={{ $impact }}</div>
                @endfor

                @for ($prob = 5; $prob >= 1; $prob--)
                    <div class="flex items-center justify-center font-mono-num text-[#6E7977] font-medium">P={{ $prob }}</div>
                    @for ($impact = 1; $impact <= 5; $impact++)
                        @php
                            $score = $prob * $impact;
                            $cellRisks = $heatMap[$prob][$impact];
                            $bg = match (true) {
                                $score >= 15 => 'bg-[#FFDAD6] text-[#93000A]',
                                $score >= 9 => 'bg-[#FFDBCE] text-[#552007]',
                                $score >= 5 => 'bg-[#FEF3C7] text-[#78350F]',
                                default => 'bg-[#DCFCE7] text-[#14532D]',
                            };
                        @endphp
                        <div class="rounded-lg h-14 flex flex-col items-center justify-center font-mono-num {{ $bg }}"
                             title="{{ $cellRisks->pluck('title')->join(', ') }}">
                            <span class="font-semibold">{{ $score }}</span>
                            @if ($cellRisks->isNotEmpty())
                                <span class="text-[10px] font-sans">{{ $cellRisks->count() }} risk{{ $cellRisks->count() > 1 ? 's' : '' }}</span>
                            @endif
                        </div>
                    @endfor
                @endfor
            </div>
        </div>

        <div class="bg-[#F1F4F3] rounded-2xl p-5">
            <h2 class="font-display font-semibold text-base text-[#181C1C] mb-3">Log New Risk</h2>
            <form method="POST" action="{{ route('risks.store', $project) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Title</label>
                    <input name="title" required class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-[#3E4947] mb-1">Probability (1–5)</label>
                        <input name="probability" type="number" min="1" max="5" value="3" required class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm font-mono-num">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#3E4947] mb-1">Impact (1–5)</label>
                        <input name="impact" type="number" min="1" max="5" value="3" required class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm font-mono-num">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Owner</label>
                    <select name="owner_id" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm">
                        <option value="">Unassigned</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Mitigation</label>
                    <textarea name="mitigation" rows="2" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-[#005C55] text-white text-sm font-medium">Add Risk</button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[#D9E5E2] overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-[#F1F4F3] text-xs text-[#3E4947]">
                <tr>
                    <th class="px-4 py-2.5 text-left font-medium">Risk</th>
                    <th class="px-4 py-2.5 text-left font-medium">P × I</th>
                    <th class="px-4 py-2.5 text-left font-medium">Score</th>
                    <th class="px-4 py-2.5 text-left font-medium">Owner</th>
                    <th class="px-4 py-2.5 text-left font-medium">Mitigation</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#EBEFED]">
                @forelse ($risks as $risk)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#181C1C]">{{ $risk->title }}</td>
                        <td class="px-4 py-3 font-mono-num text-xs">{{ $risk->probability }} × {{ $risk->impact }}</td>
                        <td class="px-4 py-3 font-mono-num text-xs font-semibold">{{ $risk->score }}</td>
                        <td class="px-4 py-3 text-xs text-[#3E4947]">{{ $risk->owner?->name ?? 'Unassigned' }}</td>
                        <td class="px-4 py-3 text-xs text-[#3E4947]">{{ $risk->mitigation ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-xs text-[#6E7977]">No risks logged yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
