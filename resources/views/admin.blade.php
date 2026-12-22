<x-site title="Dashboard" :admin="true" :unread="$unreadMessagesCount">
    <div class="shell pt-12">
        <h1 class="text-4xl" data-reveal>Dashboard</h1>

        <dl class="mt-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                'Waiting' => $reports->count(),
                'High or critical' => $reports->whereIn('severity', ['high', 'critical'])->count(),
                'Resolved' => $completedReports,
                'Unread messages' => $unreadMessagesCount,
            ] as $label => $value)
                <div class="panel p-6 flex flex-col-reverse justify-end" data-reveal style="--i: {{ $loop->index }}">
                    <dt class="mt-2 text-sm text-mist">{{ $label }}</dt>
                    <dd class="font-display font-semibold text-4xl tabular-nums {{ $loop->index === 1 && $value ? 'text-high' : '' }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-12 grid lg:grid-cols-[1.7fr_1fr] gap-8 items-start">
            <section data-reveal>
                <h2 class="text-2xl">Waiting for action</h2>
                <p class="hint mt-1">Most serious first.</p>
                <ul class="mt-5 grid gap-3 max-h-[44rem] overflow-y-auto pr-1">
                    @forelse ($reports as $report)
                        <li class="panel p-4 sev-{{ $report->severity }}">
                            <div class="flex gap-4 items-start">
                                <span class="glyph"><x-disaster-icon :type="$report->disaster_type" /></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <a href="{{ route('report.view', ['id' => $report->id]) }}" class="font-semibold hover:text-signal break-words">{{ $report->typeLabel() }} in {{ $report->location }}, {{ $report->state }}</a>
                                        <x-report-tag :report="$report" />
                                    </div>
                                    <p class="mt-1 text-sm text-mist break-words">{{ Str::limit($report->description, 160) }}</p>
                                    <p class="mt-1 text-xs text-mist">{{ $report->occurredAt()->diffForHumans() }}</p>
                                    <div class="mt-3 flex gap-2">
                                        <form action="{{ route('admin.mark-as-done', $report->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">Mark resolved</button>
                                        </form>
                                        <form action="{{ route('admin.delete-report', $report->id) }}" method="POST" onsubmit="return confirm('Delete this report permanently?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="panel p-8 text-center text-mist">Nothing is waiting. New reports will appear here.</li>
                    @endforelse
                </ul>
            </section>

            <div class="grid gap-8">
                <section data-reveal style="--i: 1">
                    <h2 class="text-2xl">Recent messages</h2>
                    <ul class="mt-5 grid gap-3">
                        @forelse ($recentMessages as $message)
                            <li>
                                <a href="{{ route('admin.chat', ['user_id' => $message->user_id]) }}" class="block panel p-4 hover:border-signal transition-colors">
                                    <span class="flex justify-between gap-3">
                                        <span class="font-semibold">{{ $message->user->name }}</span>
                                        @unless ($message->read)<span class="tag">New</span>@endunless
                                    </span>
                                    <span class="block mt-1 text-sm text-mist break-words">{{ Str::limit($message->message, 70) }}</span>
                                    <span class="block mt-1 text-xs text-mist">{{ $message->created_at->diffForHumans() }}</span>
                                </a>
                            </li>
                        @empty
                            <li class="panel p-6 text-mist">No messages yet.</li>
                        @endforelse
                    </ul>
                </section>

                @if ($completed->isNotEmpty())
                    <section data-reveal style="--i: 2">
                        <h2 class="text-2xl">Recently resolved</h2>
                        <ul class="mt-5 panel divide-y divide-line">
                            @foreach ($completed as $report)
                                <li class="p-4 flex justify-between items-center gap-3">
                                    <a href="{{ route('report.view', ['id' => $report->id]) }}" class="text-sm hover:text-signal min-w-0 break-words">{{ $report->typeLabel() }} in {{ $report->location }}</a>
                                    <form action="{{ route('admin.revert-to-pending', $report->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-ghost btn-sm">Reopen</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>

        <section class="mt-16">
            <h2 class="text-2xl mb-5" data-reveal>Map</h2>
            <div data-reveal><x-report-map /></div>
        </section>
    </div>

    <x-slot:scripts>
        <script>
            document.addEventListener('DOMContentLoaded', () => Alertify.createFilteredReportMap('map'));
        </script>
    </x-slot:scripts>
</x-site>
