@extends('layouts.app')

@section('title', 'Projects & Profiles')
@section('topbar_context', $projects->count().' Workspace Projects')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-[#181C1C]">Projects &amp; Governance Profiles</h1>
        <p class="text-sm text-[#3E4947] mt-1">Configure project metadata and review automatic Lite, Standard, or Formal workflow suggestions.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        @forelse ($projects as $p)
            <div class="bg-white rounded-xl border border-[#D9E5E2] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <h2 class="font-display font-semibold text-base text-[#181C1C]">
                            <span class="font-mono-num text-[#005C55]">{{ $p->key }}</span> · {{ $p->name }}
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#C5E6E1] text-[#173532] shrink-0">
                            {{ $p->profile->label() }}
                        </span>
                    </div>
                    <p class="text-xs text-[#6E7977] mb-3 font-mono-num">{{ $p->team_size }} members · {{ $p->duration_weeks }} weeks</p>
                    <p class="text-sm text-[#3E4947] mb-4">{{ $p->description ?: $p->suggestion_reason }}</p>
                </div>

                <div class="pt-3 border-t border-[#EBEFED] flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $p->status->value === 'active' ? 'bg-[#DCFCE7] text-[#14532D]' : 'bg-[#FEF3C7] text-[#78350F]' }}">
                        {{ $p->status->label() }}
                    </span>

                    <div class="flex items-center gap-2">
                        @if ($p->status->value === 'draft' && auth()->user()->can('activate', $p))
                            <form method="POST" action="{{ route('projects.activate', $p) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-xs font-medium transition">
                                    Activate Project
                                </button>
                            </form>
                        @elseif ($p->isLite())
                            <a href="{{ route('board.index', $p) }}" class="text-xs font-medium text-[#6E7977] hover:text-[#005C55]">Sprints hidden →</a>
                        @else
                            <a href="{{ route('board.index', $p) }}" class="text-xs font-semibold text-[#005C55] hover:underline">Open Board →</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 bg-white rounded-xl border border-[#D9E5E2] p-8 text-center text-sm text-[#6E7977]">
                No assigned projects found for your role.
            </div>
        @endforelse
    </div>

    @can('create', \App\Models\Project::class)
        <div class="bg-white rounded-2xl border border-[#D9E5E2] p-6" id="create-project-panel">
            <h2 class="font-display font-semibold text-lg text-[#181C1C] mb-4">Create New Project</h2>
            <form method="POST" action="{{ route('projects.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                @csrf
                <div class="lg:col-span-2 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#3E4947] mb-1">Project Key</label>
                            <input name="key" type="text" maxlength="10" placeholder="PAY" required
                                   class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm font-mono-num uppercase">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#3E4947] mb-1">Project Name</label>
                            <input name="name" type="text" placeholder="Checkout & Billing Portal" required
                                   class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#3E4947] mb-1">Team Size</label>
                            <input id="p-team" name="team_size" type="number" min="1" value="4" required
                                   class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm font-mono-num">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#3E4947] mb-1">Duration (Weeks)</label>
                            <input id="p-weeks" name="duration_weeks" type="number" min="1" value="8" required
                                   class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm font-mono-num">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#3E4947] mb-1">Criticality</label>
                            <select id="p-crit" name="criticality" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-[#3E4947]">
                            <input id="p-ext" type="checkbox" name="is_external_customer" value="1" class="rounded border-[#BDC9C6] text-[#005C55]">
                            External customer?
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-[#3E4947]">
                            <input id="p-contract" type="checkbox" name="has_formal_contract" value="1" class="rounded border-[#BDC9C6] text-[#005C55]">
                            Formal contract?
                        </label>
                    </div>
                </div>

                <div class="bg-[#F1F4F3] rounded-xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-[#3E4947]">Suggested Profile</span>
                            <span id="suggested-badge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#C5E6E1] text-[#173532]">Standard</span>
                        </div>
                        <p id="suggested-reason" class="text-xs text-[#3E4947] mb-4">
                            Team size &gt; 3 or duration &gt; 6 weeks without external contract/high criticality.
                        </p>

                        <label class="block text-xs font-medium text-[#3E4947] mb-1">PM Profile Selection</label>
                        <select id="p-profile" name="profile" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] bg-white text-sm mb-4">
                            <option value="lite">Lite</option>
                            <option value="standard" selected>Standard</option>
                            <option value="formal">Formal</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-sm font-medium transition">
                        Create Draft Project
                    </button>
                </div>
            </form>
        </div>

        <script>
            (function () {
                const team = document.getElementById('p-team');
                const weeks = document.getElementById('p-weeks');
                const crit = document.getElementById('p-crit');
                const ext = document.getElementById('p-ext');
                const contract = document.getElementById('p-contract');
                const badge = document.getElementById('suggested-badge');
                const reason = document.getElementById('suggested-reason');
                const profile = document.getElementById('p-profile');

                function updateSuggestion() {
                    const t = parseInt(team.value || '0', 10);
                    const w = parseInt(weeks.value || '0', 10);
                    const c = crit.value;
                    const formalReasons = [];
                    if (ext.checked) formalReasons.push('external customer selected');
                    if (contract.checked) formalReasons.push('formal contract selected');
                    if (c === 'high') formalReasons.push('high criticality');

                    if (formalReasons.length > 0) {
                        badge.textContent = 'Formal';
                        reason.textContent = 'Suggested Formal: ' + formalReasons.join(', ') + '.';
                        profile.value = 'formal';
                    } else if (t <= 3 && w <= 6) {
                        badge.textContent = 'Lite';
                        reason.textContent = 'Suggested Lite: team <= 3 and duration <= 6 weeks.';
                        profile.value = 'lite';
                    } else {
                        badge.textContent = 'Standard';
                        reason.textContent = 'Team size > 3 or duration > 6 weeks without external contract/high criticality.';
                        profile.value = 'standard';
                    }
                }

                [team, weeks, crit, ext, contract].forEach(el => el.addEventListener('change', updateSuggestion));
                [team, weeks].forEach(el => el.addEventListener('input', updateSuggestion));
            })();
        </script>
    @endcan
@endsection
