{{-- Pass :admin="true" on admin pages, with :unread for the chat badge. --}}
@props(['admin' => false, 'unread' => 0])

@php
    $links = $admin
        ? ['/admin' => 'Dashboard', '/admin/analytics' => 'Analytics', '/admin/chat' => 'Chat', '/export' => 'Export']
        : ['/' => 'Home', '/report' => 'Report a disaster'];

    if (! $admin && auth()->check()) {
        $links += auth()->user()->isAdmin() ? ['/admin' => 'Admin'] : ['/chat' => 'Chat'];
    }
@endphp

<header class="site-header md:sticky md:top-0 z-[1100] border-b border-line bg-ink/80 backdrop-blur-lg">
    <div class="shell py-3 flex flex-wrap gap-x-6 gap-y-2 justify-between items-center">
        <a href="/" class="flex items-center gap-2.5 font-display font-semibold text-xl text-frost">
            <svg viewBox="0 0 24 24" class="w-7 h-7 text-signal" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="2.5" fill="currentColor" stroke="none" />
                <path d="M7.5 16.500a6.4 6.4 0 0 1 0-9M16.5 7.500a6.4 6.4 0 0 1 0 9M4.5 19.500a10.6 10.6 0 0 1 0-15M19.5 4.500a10.6 10.6 0 0 1 0 15" />
            </svg>
            Alertify
        </a>
        <nav aria-label="Main" class="relative max-w-full overflow-x-auto [scrollbar-width:none] -mx-3 md:mx-0">
            <ul class="flex gap-1 items-center text-sm font-medium whitespace-nowrap pb-0.5">
                @foreach ($links as $url => $label)
                    @php($current = request()->is(ltrim($url, '/') ?: '/') || ($url === '/' && request()->is('home')))
                    <li>
                        <a href="{{ $url }}" @if ($current) aria-current="page" @endif
                            class="relative inline-flex items-center px-3 py-2 transition-colors {{ $current ? 'text-frost' : 'text-mist hover:text-frost' }}">
                            {{ $label }}
                            @if ($url === '/admin/chat' && $unread > 0)
                                <span class="ml-1.5 bg-critical text-ink text-xs font-bold rounded-full px-1.5 py-0.5">{{ $unread }}<span class="sr-only"> unread</span></span>
                            @endif
                            @if ($current)
                                <span class="nav-current absolute inset-x-3 bottom-0 h-0.5 rounded bg-signal"></span>
                            @endif
                        </a>
                    </li>
                @endforeach

                @auth
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-2 text-mist hover:text-frost transition-colors">Log out</button>
                        </form>
                    </li>
                @else
                    <li><a href="/login" class="inline-block px-3 py-2 transition-colors {{ request()->is('login') ? 'text-frost' : 'text-mist hover:text-frost' }}">Log in</a></li>
                    <li><a href="/signup" class="btn btn-ghost btn-sm ml-1">Sign up</a></li>
                @endauth
            </ul>
        </nav>
    </div>
</header>
