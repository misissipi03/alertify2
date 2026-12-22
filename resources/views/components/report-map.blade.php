{{-- Filterable report map with a matching list and legend. Started by Alertify.createFilteredReportMap('map'). --}}
@props(['period' => 'all'])

<div class="panel p-3 sm:p-4">
    <div class="flex flex-wrap gap-3 items-end mb-4">
        <div class="flex-1 min-w-[9rem]">
            <label for="disasterTypeFilter" class="label">What happened</label>
            <select id="disasterTypeFilter" class="field">
                <option value="">Everything</option>
                @foreach (App\Support\Disasters::types() as $key => $type)
                    <option value="{{ $key }}">{{ $type['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[9rem]">
            <label for="dateRangeFilter" class="label">Reported in</label>
            <select id="dateRangeFilter" class="field">
                @foreach (['1' => 'Last 24 hours', '3' => 'Last 3 days', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last year', 'all' => 'All time'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[9rem]">
            <label for="statusFilter" class="label">Status</label>
            <select id="statusFilter" class="field">
                <option value="">Active and resolved</option>
                <option value="pending">Active only</option>
                <option value="done">Resolved only</option>
            </select>
        </div>
    </div>

    <div class="grid lg:grid-cols-[1fr_20rem] gap-4">
        <div id="map" class="h-[26rem] lg:h-[36rem] rounded-xl overflow-hidden isolate" role="region" aria-label="Map of disaster reports"></div>
        <div class="flex flex-col min-h-0 lg:h-[36rem]">
            <p id="reportCount" role="status" class="font-display font-semibold px-3 pb-2">Loading reports…</p>
            <ul id="reportList" class="overflow-y-auto max-h-80 lg:max-h-none flex-1"></ul>
        </div>
    </div>

    <dl class="flex flex-wrap gap-x-8 gap-y-3 mt-4 px-1 text-sm">
        @foreach (App\Support\Disasters::severities() as $key => $severity)
            <div class="flex items-center gap-2.5 sev-{{ $key }}">
                <span class="w-3.5 h-3.5 rounded-full rounded-bl-none -rotate-45 shrink-0" style="background: var(--sev)" aria-hidden="true"></span>
                <dt class="font-semibold">{{ $severity['label'] }}</dt>
                <dd class="text-mist">{{ $severity['meaning'] }}</dd>
            </div>
        @endforeach
        <div class="flex items-center gap-2.5">
            <span class="grid place-items-center w-4 h-4 rounded-full bg-signal text-ink text-[10px] font-bold" aria-hidden="true">&#10003;</span>
            <dt class="font-semibold">Resolved</dt>
            <dd class="text-mist">Already dealt with.</dd>
        </div>
    </dl>
</div>
