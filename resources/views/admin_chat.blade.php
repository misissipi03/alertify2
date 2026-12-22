<x-site title="Chat" :admin="true" :unread="$unreadMessagesCount">
    <div class="shell pt-12">
        <h1 class="text-4xl" data-reveal>Conversations</h1>

        <div class="mt-8 grid md:grid-cols-[18rem_1fr] gap-6" data-reveal style="--i: 1">
            <nav class="panel p-2 max-h-60 md:max-h-[36rem] overflow-y-auto" aria-label="People">
                @forelse ($chatUsers as $user)
                    <a href="{{ route('admin.chat', ['user_id' => $user->id]) }}" @if ($selectedUser?->id === $user->id) aria-current="true" @endif
                        class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl transition-colors hover:bg-raised aria-[current]:bg-raised">
                        <span class="min-w-0">
                            <span class="block font-medium truncate">{{ $user->name }}</span>
                            <span class="block text-sm text-mist truncate">{{ $user->email }}</span>
                        </span>
                        @if ($user->unread_count > 0)
                            <span class="bg-critical text-ink text-xs font-bold rounded-full px-2 py-0.5">{{ $user->unread_count }}<span class="sr-only"> unread</span></span>
                        @endif
                    </a>
                @empty
                    <p class="hint p-4">When someone sends a message, they will appear here.</p>
                @endforelse
            </nav>

            <section class="panel flex flex-col h-[36rem] overflow-hidden" aria-label="Conversation">
                @if ($selectedUser)
                    <header class="border-b border-line px-5 py-4">
                        <h2 class="text-lg">{{ $selectedUser->name }}</h2>
                    </header>
                    <div id="chat-messages" class="flex-1 overflow-y-auto p-5 grid gap-3 content-start" aria-live="polite"></div>
                    <x-chat-form />
                @else
                    <p class="m-auto p-8 text-center text-mist">Choose a person to read and answer their messages.</p>
                @endif
            </section>
        </div>
    </div>

    @if ($selectedUser)
        <x-slot:scripts>
            <script>
                document.addEventListener('DOMContentLoaded', () => Alertify.startChat({
                    mine: 'admin',
                    mineClass: 'bg-signal text-ink rounded-br-sm',
                    fetchUrl: @js(route('admin.chat.user-messages', $selectedUser->id, absolute: false)),
                    sendUrl: @js(route('admin.chat.send', absolute: false)),
                    payload: { user_id: {{ $selectedUser->id }} },
                    messages: @js($messages),
                }));
            </script>
        </x-slot:scripts>
    @endif
</x-site>
