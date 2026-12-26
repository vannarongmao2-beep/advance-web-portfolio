@extends('layouts.app')

@section('title', 'Bug Report & Triage')
@section('topbar_context', 'Severity Routing & Notifications')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold text-[#181C1C]">Bug Report &amp; Triage</h1>
        <p class="text-sm text-[#3E4947] mt-1">Log defects with severity-based routing and preview who will be notified before saving.</p>
    </div>

    <form method="POST" action="{{ route('bugs.store', $project) }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#D9E5E2] p-6 space-y-4">
            <h2 class="font-display font-semibold text-base text-[#181C1C]">New Bug Report</h2>

            <div>
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Bug Title</label>
                <input name="title" required placeholder="Session timeout drops active sprint form"
                       class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Severity</label>
                    <select id="bug-severity" name="severity" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                        <option value="s1">S1 — Critical</option>
                        <option value="s2">S2 — High</option>
                        <option value="s3">S3 — Medium</option>
                        <option value="s4">S4 — Low</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Where Found</label>
                    <select name="where_found" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                        <option value="Production">Production</option>
                        <option value="Staging">Staging</option>
                        <option value="QA">QA</option>
                        <option value="Local">Local</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Related Item</label>
                    <select id="bug-related" name="related_item_id" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm">
                        <option value="">None</option>
                        @foreach ($relatedItems as $ri)
                            <option value="{{ $ri->id }}">{{ $ri->key }} · {{ $ri->assignee?->name ?? 'Unassigned' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-[#3E4947] mb-1">Steps to Reproduce</label>
                <textarea name="steps_to_reproduce" rows="3" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Expected Result</label>
                    <textarea name="expected_result" rows="2" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#3E4947] mb-1">Actual Result</label>
                    <textarea name="actual_result" rows="2" class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm"></textarea>
                </div>
            </div>
        </div>

        <div class="bg-[#F1F4F3] rounded-2xl p-6 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-semibold text-base text-[#181C1C]">Routing Preview</h2>
                    <span id="preview-badge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFDAD6] text-[#93000A]">S1 · Critical</span>
                </div>

                <div class="bg-white rounded-xl p-4 border border-[#D9E5E2]">
                    <div class="text-xs font-semibold text-[#3E4947] mb-1">Automatic Destination</div>
                    <p id="preview-dest" class="text-sm text-[#181C1C]">{{ $initialPreview['destination'] }}</p>
                </div>

                <div class="bg-white rounded-xl p-4 border border-[#D9E5E2]">
                    <div class="text-xs font-semibold text-[#3E4947] mb-2">Laravel Notifications</div>
                    <ul id="preview-recipients" class="text-xs text-[#3E4947] space-y-1">
                        @forelse ($initialPreview['recipients'] as $r)
                            <li>• {{ $r->role->label() }}: {{ $r->name }}</li>
                        @empty
                            <li class="text-[#6E7977]">No automatic notifications for this severity.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <button type="submit" class="mt-6 w-full py-2.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-sm font-medium transition">
                Save &amp; Route Bug Report
            </button>
        </div>
    </form>

    <script>
        (function () {
            const sev = document.getElementById('bug-severity');
            const rel = document.getElementById('bug-related');
            const badge = document.getElementById('preview-badge');
            const dest = document.getElementById('preview-dest');
            const list = document.getElementById('preview-recipients');

            const badgeStyles = {
                s1: ['S1 · Critical', 'bg-[#FFDAD6] text-[#93000A]'],
                s2: ['S2 · High', 'bg-[#FFDBCE] text-[#552007]'],
                s3: ['S3 · Medium', 'bg-[#FEF3C7] text-[#78350F]'],
                s4: ['S4 · Low', 'bg-[#EBEFED] text-[#3E4947]'],
            };

            async function refreshPreview() {
                const url = `{{ route('bugs.preview', $project) }}?severity=${sev.value}&related_item_id=${rel.value}`;
                const res = await fetch(url);
                const data = await res.json();
                const [label, cls] = badgeStyles[sev.value] || badgeStyles.s1;
                badge.textContent = label;
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-semibold ' + cls;
                dest.textContent = data.destination;
                list.innerHTML = data.recipients.length
                    ? data.recipients.map(r => `<li>• ${r.role}: ${r.name}</li>`).join('')
                    : '<li class="text-[#6E7977]">No automatic notifications for this severity.</li>';
            }

            sev.addEventListener('change', refreshPreview);
            rel.addEventListener('change', refreshPreview);
        })();
    </script>
@endsection
