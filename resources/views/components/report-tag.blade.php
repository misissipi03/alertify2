@props(['report'])
@if ($report->status === 'done')
    <span class="tag sev-done">Resolved</span>
@else
    <span class="tag sev-{{ $report->severity }}">{{ App\Support\Disasters::severity($report->severity)['label'] }}</span>
@endif
