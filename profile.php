<?php
require 'security.php';
require_login();
require 'db.php';

$statement = $pdo->prepare('SELECT username, email, profile_pic FROM users WHERE id = ?');
$statement->execute([$_SESSION['user_id']]);
$user = $statement->fetch();
if (!$user) {
    header('Location: logout.php');
    exit;
}
$profilePic = (string) ($user['profile_pic'] ?? '');
$isUploadedProfile = preg_match('#^uploads/(?:profiles/)?[A-Za-z0-9_-][A-Za-z0-9._-]*\.(?:jpe?g|png|gif|webp)$#i', $profilePic) === 1;
$profileUrl = $isUploadedProfile ? 'media.php?profile=1' : 'assets/default-profile.svg';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil — ChatHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="hub-container">
    <nav class="sidebar" aria-label="Navigation principale">
        <h2>ChatHub</h2>
        <ul>
            <li><a href="dashboard.php">Accueil</a></li>
            <li><a href="chat.php">Messages</a></li>
            <li><a href="profile.php" aria-current="page">Profil</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
    <main class="profile-container">
        <h1>Profil de <?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="profile-pic"><img src="<?= htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Photo de profil"></div>
        <form action="update_profile.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <label for="profile_pic">Changer la photo (5 Mo max.)</label>
            <input type="file" name="profile_pic" id="profile_pic" accept="image/jpeg,image/png,image/gif,image/webp" required>
            <button type="submit">Mettre à jour</button>
        </form>
        <div class="user-info">
            <p><strong>Nom d’utilisateur :</strong> <?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>E-mail :</strong> <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="chat.php" class="back-btn">Retour au chat</a>
    </main>
</div>
</body>
</html>
