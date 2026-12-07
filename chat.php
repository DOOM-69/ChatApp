<?php
require 'security.php';
require_login();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Messages — ChatHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="hub-container">
    <nav class="sidebar" aria-label="Navigation principale">
        <h2>ChatHub</h2>
        <ul>
            <li><a href="dashboard.php">Accueil</a></li>
            <li><a href="chat.php" aria-current="page">Messages</a></li>
            <li><a href="profile.php">Profil</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
    <main class="chat-container">
        <h1>Chat de <?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <div id="chat-status" class="status" role="status" aria-live="polite"></div>
        <div id="chat-box" class="chat-box" aria-live="polite"></div>
        <form id="message-form" class="message-form" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <label class="sr-only" for="message">Message</label>
            <textarea id="message" name="content" maxlength="2000" rows="2" placeholder="Écrivez un message…"></textarea>
            <label class="file-picker" for="media">Photo ou vidéo (25 Mo max.)</label>
            <input id="media" name="media" type="file" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime">
            <button id="send-button" type="submit">Envoyer</button>
        </form>
    </main>
</div>
<script src="chat.js" defer></script>
</body>
</html>
