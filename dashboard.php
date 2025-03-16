<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="hub-container">
        <!-- Menu de navigation -->
        <nav class="sidebar">
            <h2>ChatHub</h2>
            <ul>
                <li><a href="dashboard.php">Accueil</a></li>
                <li><a href="chat.php">Messages</a></li>
                <li><a href="profile.php">Profil</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>

        <!-- Zone de contenu -->
        <div class="content">
            <h1>Bienvenue sur ChatHub ! 🚀</h1>
            <p>Commence à discuter ou explore ton profil.</p>
        </div>
    </div>
</body>
</html>
