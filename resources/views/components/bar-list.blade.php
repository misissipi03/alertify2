{{-- Ranked horizontal bars. $rows is label => count. --}}
@props(['rows', 'severity' => false])
@php($max = max(1, collect($rows)->max() ?? 1))
<dl class="grid gap-4">
    @forelse ($rows as $label => $count)
        <div class="{{ $severity ? 'sev-'.$label : '' }}">
            <div class="flex justify-between gap-4 text-sm mb-1.5">
                <dt>{{ $severity ? App\Support\Disasters::severity($label)['label'] : $label }}</dt>
                <dd class="font-semibold tabular-nums">{{ $count }}</dd>
            </div>
            <div class="h-2.5 rounded-r bg-raised" aria-hidden="true">
                <div class="h-full rounded-r" style="width: {{ round($count / $max * 100, 1) }}%; background: {{ $severity ? 'var(--sev)' : '#3df5a6' }}"></div>
            </div>
        </div>
    @empty
        <p class="hint">No reports yet.</p>
    @endforelse
</dl>
