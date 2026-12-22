<div id="paginated-reports" class="panel p-6 sm:p-8">
    <h2 class="text-xl">All reports</h2>
    <div class="mt-5 flex flex-wrap gap-3">
        <input type="search" wire:model.live.debounce.500ms="search" aria-label="Search reports" placeholder="Search place, state, type, severity or status" class="field flex-1 min-w-[15rem]">
        <select wire:model.live="perPage" aria-label="Rows per page" class="field w-auto">
            @foreach ([10, 25, 50] as $size)<option value="{{ $size }}">{{ $size }} rows</option>@endforeach
        </select>
        <button wire:click="export" type="button" class="btn btn-ghost">Export CSV</button>
    </div>

    <div class="relative overflow-x-auto mt-5">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-line text-mist">
                    @foreach (['id' => '#', 'location' => 'Place', 'state' => 'State', 'disaster_type' => 'Type', 'severity' => 'Severity', 'status' => 'Status', 'date' => 'Date', 'time' => 'Time'] as $field => $label)
                        <th scope="col" class="font-medium" @if ($sortField === $field) aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <button type="button" wire:click="sortBy('{{ $field }}')" class="px-3 py-3 whitespace-nowrap hover:text-frost {{ $sortField === $field ? 'text-signal' : '' }}">{{ $label }}
                                @if ($sortField === $field)<span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>@endif
                            </button>
                        </th>
                    @endforeach
                    <th scope="col"><span class="sr-only">Open</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                    <tr wire:key="report-{{ $report->id }}" class="border-b border-line/60 hover:bg-raised transition-colors sev-{{ $report->severity }}">
                        <td class="px-3 py-3 tabular-nums text-mist">{{ $report->id }}</td>
                        <td class="px-3 py-3 font-medium break-words max-w-[16rem]">{{ $report->location }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ $report->state }}</td>
                        <td class="px-3 py-3">{{ $report->typeLabel() }}</td>
                        <td class="px-3 py-3"><span class="tag">{{ ucfirst($report->severity) }}</span></td>
                        <td class="px-3 py-3">{{ $report->status === 'done' ? 'Resolved' : 'Active' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap tabular-nums">{{ $report->date }}</td>
                        <td class="px-3 py-3 tabular-nums">{{ substr($report->time, 0, 5) }}</td>
                        <td class="px-3 py-3"><a href="{{ route('report.view', ['id' => $report->id]) }}" class="text-signal hover:text-frost font-medium">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-mist py-10">No reports found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $reports->links(data: ['scrollTo' => '#paginated-reports']) }}</div>
</div>
