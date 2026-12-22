<x-site title="Analytics" :admin="true" :unread="$unreadMessagesCount">
    <x-slot:head>@livewireStyles</x-slot:head>

    <div class="shell pt-12">
        <h1 class="text-4xl" data-reveal>Analytics</h1>

        <dl class="mt-8 grid grid-cols-3 gap-4">
            @foreach (['All reports' => $totalReports, 'Active' => $pendingReports, 'Resolved' => $completedReports] as $label => $value)
                <div class="panel p-6 flex flex-col-reverse justify-end" data-reveal style="--i: {{ $loop->index }}">
                    <dt class="mt-2 text-sm text-mist">{{ $label }}</dt>
                    <dd class="font-display font-semibold text-4xl tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="panel p-6 sm:p-8 mt-6" data-reveal>
            <h2 class="text-xl">Reports per month</h2>
            <p class="hint">The 12 most recent months that have reports.</p>
            @php($peak = max(1, $months->max() ?? 1))
            <div class="relative overflow-x-auto mt-6">
                <ol class="flex items-end gap-2 h-64 min-w-[34rem]">
                    @foreach ($months as $month => $count)
                        <li class="flex-1 h-full flex flex-col justify-end items-center gap-2 text-sm">
                            <span class="font-semibold tabular-nums">{{ $count }}</span>
                            <span class="w-full max-w-12 rounded-t bg-signal" style="height: {{ round($count / $peak * 74, 1) }}%" aria-hidden="true"></span>
                            <span class="text-mist whitespace-nowrap">{{ \Carbon\Carbon::parse($month.'-01')->format("M 'y") }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <div class="mt-6 grid md:grid-cols-2 gap-6">
            <section class="panel p-6 sm:p-8" data-reveal>
                <h2 class="text-xl mb-6">What was reported</h2>
                <x-bar-list :rows="$byType" />
            </section>
            <section class="panel p-6 sm:p-8" data-reveal style="--i: 1">
                <h2 class="text-xl mb-6">Active reports by severity</h2>
                <x-bar-list :rows="$bySeverity" :severity="true" />
            </section>
            <section class="panel p-6 sm:p-8" data-reveal>
                <h2 class="text-xl mb-6">Most affected states</h2>
                <x-bar-list :rows="$topStates" />
            </section>
            <section class="panel p-6 sm:p-8" data-reveal style="--i: 1">
                <h2 class="text-xl mb-6">Most affected places</h2>
                <x-bar-list :rows="$topLocations" />
            </section>
        </div>

        <section class="mt-6" data-reveal>
            @livewire('analytics-table')
        </section>

        <section class="panel p-4 mt-6" data-reveal>
            <h2 class="text-xl px-2 pt-2 pb-4">Where reports come from</h2>
            <div id="analyticsMap" class="h-[30rem] rounded-xl overflow-hidden isolate" role="region" aria-label="Map of all reports"></div>
        </section>
    </div>

    <x-slot:scripts>
        @livewireScripts
        <script>
            document.addEventListener('DOMContentLoaded', () => Alertify.showReports('analyticsMap', @js($reports)));
        </script>
    </x-slot:scripts>
</x-site>
