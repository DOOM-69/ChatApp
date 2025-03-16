// Fonction pour charger les nouveaux messages
function loadMessages() {
    const chatBox = document.querySelector('.chat-box');
    fetch('get_messages.php') // Ce fichier va récupérer les messages depuis la base de données
        .then(response => response.json())
        .then(data => {
            chatBox.innerHTML = ''; // Vider la boîte de discussion avant d'ajouter les nouveaux messages
            data.forEach(message => {
                const messageElement = document.createElement('div');
                messageElement.classList.add('message');
                messageElement.textContent = message.content;
                chatBox.appendChild(messageElement);
            });
            chatBox.scrollTop = chatBox.scrollHeight; // Faire défiler jusqu'au dernier message
        })
        .catch(error => console.log(error));
}

// Fonction pour envoyer un message
function sendMessage(e) {
    e.preventDefault();
    const messageInput = document.querySelector('#messageInput');
    const content = messageInput.value;
    
    if (content.trim() === '') return; // Ne pas envoyer un message vide
    
    fetch('send_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `content=${encodeURIComponent(content)}`
    })
    .then(response => {
        messageInput.value = ''; // Effacer le champ après l'envoi
        loadMessages(); // Charger les nouveaux messages
    })
    .catch(error => console.log(error));
}

// Charger les messages toutes les 3 secondes
setInterval(loadMessages, 3000); 
