<?php
require 'security.php';
require 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token()) {
        $error = 'La session a expiré. Rechargez la page.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || strlen($username) > 50 || !preg_match('/^[\p{L}\p{N}_.-]+$/u', $username)) {
            $error = 'Choisissez un nom de 1 à 50 caractères (lettres, chiffres, ., _ ou -).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $error = 'Saisissez une adresse e-mail valide.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } else {
            try {
                $statement = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
                $statement->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                header('Location: login.php?created=1');
                exit;
            } catch (PDOException $exception) {
                error_log('ChatApp signup failed: ' . $exception->getMessage());
                $error = 'Ce nom est peut-être déjà utilisé. Vérifiez les informations et réessayez.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un compte — ChatHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<main class="form-container">
    <h1>Créer un compte</h1>
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label for="username">Nom d’utilisateur</label>
        <input id="username" type="text" name="username" maxlength="50" autocomplete="username" required>
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" maxlength="255" autocomplete="email" required>
        <label for="password">Mot de passe (8 caractères minimum)</label>
        <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
        <button type="submit">S’inscrire</button>
    </form>
    <p>Déjà inscrit ? <a href="login.php">Se connecter</a></p>
</main>
</body>
</html>
