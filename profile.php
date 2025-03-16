<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db.php';

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username, email, profile_pic FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil de <?php echo htmlspecialchars($user['username']); ?></title>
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
    <div class="profile-container">
        <h2>Profil de <?php echo htmlspecialchars($user['username']); ?></h2>
        
        <!-- Affichage de la photo de profil -->
        <div class="profile-pic">
            <img src="<?php echo $user['profile_pic'] ? $user['profile_pic'] : 'default.png'; ?>" alt="Photo de profil">
        </div>

        <!-- Formulaire de mise à jour de la photo de profil -->
        <form action="update_profile.php" method="POST" enctype="multipart/form-data">
            <label for="profile_pic">Changer la photo de profil :</label>
            <input type="file" name="profile_pic" id="profile_pic" accept="image/*">
            <button type="submit">Mettre à jour</button>
        </form>

        <div class="user-info">
            <p><strong>Nom d'utilisateur :</strong> <?php echo htmlspecialchars($user['username']); ?></p>
            <p><strong>Email :</strong> <?php echo htmlspecialchars($user['email']); ?></p>
        </div>
        <div class="profile-pic">
            <img src="uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Photo de profil">
        </div>


        <a href="chat.php" class="back-btn">Retour au Chat</a>
    </div>
</body>
</html>
