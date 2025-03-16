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
    <title>Chat Dynamique</title>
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
    <div class="chat-container">
      

        <h2>Chat de <?php echo htmlspecialchars($_SESSION['username']); ?>
            <a href="logout.php" class="logout-btn">Déconnexion</a>
        </h2>

        <!-- Zone d'affichage des messages -->
        <div id="chat-box" class="chat-box">
            <!-- Les messages s'afficheront ici dynamiquement -->
        </div>

        <!-- Formulaire d'envoi de messages -->
        <form id="message-form">
            <input type="text" id="message" placeholder="Tapez votre message..." required>
            <button type="submit">Envoyer</button>
        </form>
    </div>
</div> 
    <script src="script.js"></script>

    <script src="chat.js"></script>

</body>

</html>
