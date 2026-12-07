<?php
require 'security.php';
require 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token()) {
        $error = 'La session a expiré. Rechargez la page.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = $pdo->prepare('SELECT id, username, password FROM users WHERE username = ?');
        $statement->execute([$username]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Nom d’utilisateur ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — ChatHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<main class="form-container">
    <h1>Se connecter</h1>
    <?php if (isset($_GET['created'])): ?><p class="success">Compte créé. Vous pouvez vous connecter.</p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label for="username">Nom d’utilisateur</label>
        <input id="username" type="text" name="username" autocomplete="username" required>
        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="submit">Connexion</button>
    </form>
    <p>Pas encore de compte ? <a href="signup.php">S’inscrire</a></p>
</main>
</body>
</html>
