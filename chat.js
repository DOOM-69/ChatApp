(() => {
    const form = document.querySelector('#message-form');
    const chatBox = document.querySelector('#chat-box');
    const status = document.querySelector('#chat-status');
    const textInput = document.querySelector('#message');
    const mediaInput = document.querySelector('#media');
    const sendButton = document.querySelector('#send-button');
    const csrfToken = form.querySelector('[name="csrf_token"]').value;

    function renderMessage(message) {
        const item = document.createElement('article');
        item.className = 'message';

        const heading = document.createElement('div');
        heading.className = 'message-heading';
        const author = document.createElement('strong');
        author.textContent = message.username || 'Utilisateur';
        const time = document.createElement('time');
        time.dateTime = message.created_at || '';
        time.textContent = message.created_at || '';
        heading.append(author, time);
        item.appendChild(heading);

        if (message.content) {
            const body = document.createElement('p');
            body.className = 'message-content';
            body.textContent = message.content;
            item.appendChild(body);
        }

        if (message.media_path && message.media_type === 'image') {
            const image = document.createElement('img');
            image.className = 'message-media';
            image.src = message.media_path;
            image.alt = 'Photo envoyée dans la conversation';
            image.loading = 'lazy';
            item.appendChild(image);
        } else if (message.media_path && message.media_type === 'video') {
            const video = document.createElement('video');
            video.className = 'message-media';
            video.src = message.media_path;
            video.controls = true;
            video.preload = 'metadata';
            video.setAttribute('aria-label', 'Vidéo envoyée dans la conversation');
            item.appendChild(video);
        }
        return item;
    }

    async function loadMessages() {
        try {
            const response = await fetch('get_messages.php', { credentials: 'same-origin', cache: 'no-store' });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Chargement impossible.');
            const wasAtBottom = chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 40;
            chatBox.replaceChildren(...data.messages.map(renderMessage));
            if (wasAtBottom) chatBox.scrollTop = chatBox.scrollHeight;
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = new FormData(form);
        sendButton.disabled = true;
        status.textContent = 'Envoi…';
        try {
            const response = await fetch('send_message.php', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrfToken },
                credentials: 'same-origin',
                body: payload
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Envoi impossible.');
            textInput.value = '';
            mediaInput.value = '';
            status.textContent = '';
            await loadMessages();
            chatBox.scrollTop = chatBox.scrollHeight;
        } catch (error) {
            status.textContent = error.message;
        } finally {
            sendButton.disabled = false;
        }
    });

    loadMessages();
    window.setInterval(loadMessages, 4000);
})();
