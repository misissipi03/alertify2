<x-site :title="$report ? $report->typeLabel().' in '.$report->location : 'Report not found'">
    <div class="shell pt-12">
        @if ($report)
            @php($type = App\Support\Disasters::type($report->disaster_type))
            @php($severity = App\Support\Disasters::severity($report->severity))
            @php($done = $report->status === 'done')
            <article class="grid lg:grid-cols-[1.1fr_1fr] gap-8 {{ $done ? 'sev-done' : 'sev-'.$report->severity }}">
                <div>
                    <div class="flex items-center gap-4" data-reveal>
                        <span class="glyph"><x-disaster-icon :type="$report->disaster_type" /></span>
                        <x-report-tag :report="$report" />
                    </div>
                    <h1 class="mt-5 text-4xl sm:text-5xl break-words" data-reveal>{{ $type['label'] }} in {{ $report->location }}</h1>
                    <p class="mt-3 text-mist" data-reveal style="--i: 1">{{ $report->state }}, {{ $report->occurredAt()->format('j F Y, g:i A') }} ({{ $report->occurredAt()->diffForHumans() }})</p>
                    <p class="mt-8 text-lg break-words max-w-[65ch]" data-reveal style="--i: 2">{{ $report->description }}</p>

                    <div class="mt-8 panel p-6" data-reveal style="--i: 3">
                        @if ($done)
                            <p class="font-semibold">This has been dealt with.</p>
                        @else
                            <p class="font-semibold" style="color: var(--sev)">{{ $severity['meaning'] }}</p>
                            <h2 class="mt-4 text-lg">What to do</h2>
                            <p class="mt-1 text-mist">{{ $type['advice'] }}</p>
                        @endif
                    </div>
                    <a href="/#live-map" class="btn btn-ghost mt-8">Back to the map</a>
                </div>
                <div class="grid gap-6 content-start" data-reveal style="--i: 2">
                    @if ($report->image)
                        <img src="{{ asset('storage/'.$report->image) }}" alt="Photo sent with this report" class="rounded-2xl w-full max-h-96 object-cover">
                    @endif
                    <div id="map" class="h-96 rounded-2xl overflow-hidden isolate border border-line" role="region" aria-label="Location of this report"></div>
                </div>
            </article>
        @else
            <div class="panel p-10 max-w-xl mx-auto text-center">
                <h1 class="text-3xl">Report not found</h1>
                <p class="mt-3 text-mist">It may have been removed, or the link may be wrong.</p>
                <a href="/#live-map" class="btn btn-primary mt-6">Back to the map</a>
            </div>
        @endif
    </div>

    @if ($report)
        <x-slot:scripts>
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const report = @js($report->only(['latitude', 'longitude', 'disaster_type', 'severity', 'status', 'location']));
                    const map = Alertify.createMap('map', [report.latitude, report.longitude], 13);
                    L.marker([report.latitude, report.longitude], { icon: Alertify.reportIcon(report), interactive: false }).addTo(map);
                });
            </script>
        </x-slot:scripts>
    @endif
</x-site>
