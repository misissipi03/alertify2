<x-site title="Disaster reports across Malaysia">
    {{-- Overview --}}
    <section id="overview" class="relative overflow-hidden">
        <div class="ripples" aria-hidden="true">
            @foreach (range(0, 3) as $n)<span style="--n: {{ $n }}"></span>@endforeach
        </div>

        <div class="shell relative grid lg:grid-cols-[1.05fr_1fr] gap-12 items-center py-14 lg:py-10">
            <div>
                <h1 class="text-[clamp(2.5rem,6vw,4.5rem)] leading-[1.02]" data-reveal>See danger early. Warn&nbsp;people nearby.</h1>
                <p class="mt-6 text-lg text-mist max-w-[34rem]" data-reveal style="--i: 1">
                    Alertify maps floods, fires, landslides, storms and earthquakes reported by people across Malaysia. Check what is happening near you, or report what you can see.
                </p>
                <div class="mt-8 flex flex-wrap gap-3" data-reveal style="--i: 2">
                    <a href="/report" class="btn btn-primary">Report a disaster</a>
                    <a href="#live-map" class="btn btn-ghost">Open the live map</a>
                </div>
                <dl class="mt-12 grid grid-cols-3 gap-4 max-w-md" data-reveal style="--i: 3">
                    @foreach (['Active reports' => $stats['active'], 'High or critical' => $stats['urgent'], 'States affected' => $stats['states']] as $label => $value)
                        <div class="flex flex-col-reverse justify-end border-l-2 border-line pl-4">
                            <dt class="text-sm text-mist">{{ $label }}</dt>
                            <dd class="font-display font-semibold text-3xl tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($feed->count() >= 6)
                <div class="waterfall" data-reveal style="--i: 2" role="region" aria-label="Latest reports">
                    @foreach ($feed->split(2) as $column)
                        <div class="waterfall-column">
                            {{-- Shown twice so the loop has no gap; the copy is hidden from assistive tech. --}}
                            @foreach ([false, true] as $copy)
                                @foreach ($column as $report)
                                    <a href="{{ route('report.view', ['id' => $report->id]) }}" @if ($copy) aria-hidden="true" tabindex="-1" @endif
                                        class="block panel p-4 hover:border-signal transition-colors {{ $report->status === 'done' ? 'sev-done' : 'sev-'.$report->severity }}">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="glyph"><x-disaster-icon :type="$report->disaster_type" /></span>
                                            <x-report-tag :report="$report" />
                                        </span>
                                        <span class="block mt-3 font-semibold leading-snug">{{ $report->typeLabel() }} in {{ $report->location }}</span>
                                        <span class="block mt-1 text-sm text-mist">{{ Str::limit($report->description, 90) }}</span>
                                        <span class="block mt-3 text-xs text-mist">{{ $report->occurredAt()->diffForHumans() }}</span>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Section menu: follows the visitor down the page --}}
    <nav data-section-nav aria-label="On this page" class="sticky top-2 md:top-[4.5rem] z-[1050] mt-6">
        <div class="shell">
            <ul class="inline-flex max-w-full overflow-x-auto gap-1 p-1 rounded-xl border border-line bg-deck/90 backdrop-blur text-sm font-medium">
                @foreach (['live-map' => 'Live map', 'how-it-works' => 'How it works', 'stay-safe' => 'Stay safe', 'get-help' => 'Get help'] as $id => $label)
                    <li><a href="#{{ $id }}" class="block whitespace-nowrap px-4 py-2 rounded-lg text-mist hover:text-frost transition-colors aria-[current]:bg-raised aria-[current]:text-frost">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
    </nav>

    <section id="live-map" class="shell pt-16">
        <h2 class="text-3xl sm:text-4xl" data-reveal>What is happening now</h2>
        <p class="mt-3 text-mist max-w-2xl" data-reveal style="--i: 1">The icon shows what happened and the colour shows how serious it is. Pins that pulse are dangerous and still active. Select one to see what to do.</p>
        <div class="mt-8" data-reveal style="--i: 2">
            <x-report-map period="30" />
        </div>
    </section>

    <section id="how-it-works" class="shell pt-28">
        <h2 class="text-3xl sm:text-4xl" data-reveal>From your street to everyone nearby</h2>
        <ol class="mt-10 grid md:grid-cols-3 gap-6">
            @foreach ([
                ['You report it', 'Say what happened and how serious it is, then mark the spot on the map. Add a photo if it is safe to take one. You do not need an account.'],
                ['It goes on the map', 'Your report appears straight away with a clear icon and colour, so anyone can understand it at a glance.'],
                ['People nearby are warned', 'Signed-in visitors who share their location see alerts within 10 km from the last 24 hours. Administrators follow up and mark it resolved.'],
            ] as $step => [$heading, $text])
                <li class="panel p-7 md:even:mt-10 md:last:mt-20" data-reveal style="--i: {{ $step }}">
                    <span class="font-display font-semibold text-5xl text-signal" aria-hidden="true">{{ $step + 1 }}</span>
                    <h3 class="mt-6 text-xl">{{ $heading }}</h3>
                    <p class="mt-3 text-mist">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section id="stay-safe" class="shell pt-28">
        <h2 class="text-3xl sm:text-4xl" data-reveal>If it happens near you</h2>
        <ul class="mt-10 grid sm:grid-cols-2 lg:grid-cols-6 gap-4">
            @foreach (App\Support\Disasters::types() as $key => $type)
                <li class="panel p-6 lg:col-span-2 {{ $loop->iteration > 3 ? 'lg:col-span-3' : '' }}" data-reveal style="--i: {{ $loop->index % 3 }}">
                    <span class="glyph"><x-disaster-icon :type="$key" /></span>
                    <h3 class="mt-4 text-lg">{{ $type['label'] }}</h3>
                    <p class="mt-2 text-mist">{{ $type['advice'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section id="get-help" class="shell pt-28">
        <div class="panel p-8 sm:p-12 flex flex-wrap items-center justify-between gap-8" data-reveal>
            <div class="max-w-xl">
                <h2 class="text-3xl">Need to ask something?</h2>
                <p class="mt-3 text-mist">Send a message to the Alertify team. For an emergency, call 999.</p>
            </div>
            @auth
                <a href="/chat" class="btn btn-primary">Start a chat</a>
            @else
                <a href="/login" class="btn btn-primary">Log in to chat</a>
            @endauth
        </div>
    </section>

    @auth
        <div id="locationPrompt" hidden class="fixed z-[1200] bottom-4 inset-x-4 sm:left-auto sm:w-96">
            <div class="toast panel p-5 shadow-2xl">
                <p id="locationPromptText" class="font-medium">Share your location to be warned about disasters within 10 km.</p>
                <div class="mt-4 flex gap-2">
                    <button id="allowLocation" type="button" class="btn btn-primary btn-sm">Share location</button>
                    <button id="dismissLocation" type="button" class="btn btn-ghost btn-sm">Not now</button>
                </div>
            </div>
        </div>
    @endauth

    <dialog id="nearbyDialog" aria-labelledby="nearbyTitle" class="panel text-frost p-6 w-[min(34rem,calc(100vw-2rem))] max-h-[80vh]">
        <form method="dialog" class="flex justify-between items-center gap-4">
            <h2 id="nearbyTitle" class="text-2xl">Alerts near you</h2>
            <button class="btn btn-ghost btn-sm">Close</button>
        </form>
        <ul id="nearbyList" class="mt-5 grid gap-3"></ul>
        <p class="hint mt-4">Reports within 10 km of you from the last 24 hours.</p>
    </dialog>

    <x-slot:scripts>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const map = Alertify.createFilteredReportMap('map');
                Alertify.startNearbyAlerts(map);
            });
        </script>
    </x-slot:scripts>
</x-site>
