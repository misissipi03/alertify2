<x-site title="Chat">
    <div class="shell pt-12 max-w-3xl">
        <h1 class="text-4xl" data-reveal>Chat with the team</h1>
        <p class="mt-2 text-mist" data-reveal style="--i: 1">Replies appear here on their own. For an emergency, call 999.</p>

        <section class="panel mt-8 flex flex-col h-[34rem] overflow-hidden" data-reveal style="--i: 2" aria-label="Conversation">
            <div id="chat-messages" class="flex-1 overflow-y-auto p-5 grid gap-3 content-start" aria-live="polite">
                <p class="text-center text-sm text-mist">Send a message and an administrator will reply.</p>
            </div>
            <x-chat-form />
        </section>
    </div>

    <x-slot:scripts>
        <script>
            document.addEventListener('DOMContentLoaded', () => Alertify.startChat({
                mine: 'user',
                mineClass: 'bg-signal text-ink rounded-br-sm',
                fetchUrl: @js(route('chat.messages', absolute: false)),
                sendUrl: @js(route('chat.send', absolute: false)),
                messages: @js($messages),
            }));
        </script>
    </x-slot:scripts>
</x-site>
