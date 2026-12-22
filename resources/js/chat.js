import { requestJson } from './helpers';

/**
 * Two-way chat that polls for new messages.
 *
 * @param {string} options.mine       sender_type shown on the right ("user" or "admin")
 * @param {string} options.mineClass  bubble classes for own messages
 * @param {string} options.fetchUrl   returns { messages }, accepts ?after_id
 * @param {string} options.sendUrl    receives { message, ...payload }
 */
export function startChat({ mine, mineClass, fetchUrl, sendUrl, payload = {}, messages = [], interval = 3000 }) {
    const list = document.getElementById('chat-messages');
    const form = document.getElementById('chat-form');
    const input = document.getElementById('message-input');
    const error = document.getElementById('chat-error');
    let lastId = 0;

    function append(newMessages) {
        const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;

        for (const message of newMessages) {
            if (message.id <= lastId) continue; // overlapping polls
            lastId = message.id;

            const isMine = message.sender_type === mine;
            const row = document.createElement('div');
            row.className = `chat-row flex ${isMine ? 'justify-end' : 'justify-start'}`;

            const bubble = document.createElement('div');
            bubble.className = `${isMine ? mineClass : 'bg-raised text-frost rounded-bl-sm'} rounded-2xl py-2.5 px-4 max-w-[80%] break-words`;

            const text = document.createElement('p');
            text.textContent = message.message;

            const time = document.createElement('p');
            time.className = 'text-xs opacity-75 mt-1';
            time.textContent = new Date(message.created_at).toLocaleString('en-US', {
                month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit',
            });

            bubble.append(text, time);
            row.append(bubble);
            list.append(row);

            if (nearBottom || isMine) list.scrollTop = list.scrollHeight;
        }
    }

    async function poll() {
        try {
            append((await requestJson(`${fetchUrl}?after_id=${lastId}`)).messages);
        } catch (e) {
            console.error('Error fetching messages:', e);
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message) return;

        const button = form.querySelector('button');
        button.disabled = true;
        error.textContent = '';
        try {
            await requestJson(sendUrl, { method: 'POST', body: JSON.stringify({ ...payload, message }) });
            input.value = '';
            await poll();
        } catch (e) {
            console.error('Error sending message:', e);
            error.textContent = 'Your message was not sent. Please try again.';
        } finally {
            button.disabled = false;
            input.focus();
        }
    });

    append(messages);
    list.scrollTop = list.scrollHeight;
    setInterval(poll, interval);
}
