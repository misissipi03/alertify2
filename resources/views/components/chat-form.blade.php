<div class="border-t border-line p-4">
    <form id="chat-form" class="flex gap-2">
        @csrf
        <input type="text" id="message-input" maxlength="500" aria-label="Message" autocomplete="off" class="field" placeholder="Type a message">
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
    <p id="chat-error" role="alert" class="text-sm text-critical mt-2 empty:hidden"></p>
</div>
