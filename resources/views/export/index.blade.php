<x-site title="Export" :admin="true">
    <div class="shell pt-12">
        <h1 class="text-4xl" data-reveal>Export data</h1>
        <p class="mt-3 text-mist max-w-2xl" data-reveal style="--i: 1">Passwords, sessions and access tokens are never included. For a full backup, run <code class="text-frost">php artisan db:export</code> on the server.</p>

        <div class="mt-8 flex flex-wrap gap-3" data-reveal style="--i: 2">
            <a href="{{ route('export.csv') }}" class="btn btn-primary">Download everything (CSV)</a>
            <a href="{{ route('export.all') }}" class="btn btn-ghost">Download everything (JSON)</a>
        </div>

        <section class="panel mt-10 max-w-2xl" data-reveal style="--i: 3">
            <h2 class="text-xl px-6 pt-6 pb-3">One table at a time</h2>
            <ul class="divide-y divide-line">
                @foreach ($tables as $table)
                    <li class="px-6 py-4 flex justify-between items-center gap-4">
                        <span class="font-medium">{{ str_replace('_', ' ', ucfirst($table)) }}</span>
                        <span class="flex gap-2">
                            <a href="{{ route('export.table.csv', $table) }}" class="btn btn-ghost btn-sm">CSV<span class="sr-only"> of {{ $table }}</span></a>
                            <a href="{{ route('export.table', $table) }}" class="btn btn-ghost btn-sm">JSON<span class="sr-only"> of {{ $table }}</span></a>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-site>
