{{-- Page shell for every page. Pass :admin="true" (and :unread) on admin pages. --}}
@props(['title', 'admin' => false, 'unread' => 0])
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b12">
    <title>{{ $title }} | Alertify</title>
    {{-- Inline, because the new page must opt in before its stylesheet has loaded. --}}
    <style>@@media (prefers-reduced-motion: no-preference) { @@view-transition { navigation: auto; } }</style>
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="min-h-screen flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:z-[2000] focus:top-3 focus:left-3 btn btn-primary">Skip to content</a>

    <x-site-header :admin="$admin" :unread="$unread" />

    <main id="main" class="flex-grow">
        @if ($message = session('success') ?? session('status'))
            <div class="shell pt-6">
                <p role="status" class="toast panel border-signal px-5 py-4 text-signal font-medium">{{ $message }}</p>
            </div>
        @endif
        @if (session('error'))
            <div class="shell pt-6">
                <p role="alert" class="toast panel border-critical px-5 py-4 text-critical font-medium">{{ session('error') }}</p>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-line mt-24">
        <div class="shell py-8 flex flex-wrap gap-4 justify-between text-sm text-mist">
            <p>&copy; {{ date('Y') }} Alertify</p>
            <p>Life in danger? Call <a href="tel:999" class="text-frost font-semibold underline underline-offset-4 hover:text-signal">999</a> first.</p>
        </div>
    </footer>

    {{ $scripts ?? '' }}
</body>
</html>
