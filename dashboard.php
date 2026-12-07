<?php
require 'security.php';
require_login();
require 'db.php';
$posts = $pdo->query(
    'SELECT p.id, p.user_id, p.content, p.media_type, p.media_path, p.created_at, u.username
     FROM posts p INNER JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC LIMIT 50'
)->fetchAll();
$commentsByPost = [];
if ($posts) {
    $ids = array_column($posts, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $statement = $pdo->prepare(
        "SELECT c.post_id, c.content, c.created_at, u.username
         FROM post_comments c INNER JOIN users u ON u.id = c.user_id
         WHERE c.post_id IN ($marks) ORDER BY c.created_at ASC"
    );
    $statement->execute($ids);
    foreach ($statement->fetchAll() as $comment) $commentsByPost[$comment['post_id']][] = $comment;
}
$e = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$errors = [
    'length' => 'Le texte de la publication est trop long.', 'upload' => 'Le fichier est invalide ou son format n’est pas accepté.',
    'empty' => 'Ajoute un texte ou choisis une photo/vidéo.', 'save' => 'La publication n’a pas pu être enregistrée.',
    'comment' => 'Le commentaire est vide ou trop long.',
];
$error = $errors[$_GET['error'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accueil — ChatHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="hub-container">
    <nav class="sidebar" aria-label="Navigation principale">
        <h2>ChatHub</h2>
        <ul>
            <li><a href="dashboard.php" aria-current="page">Accueil</a></li>
            <li><a href="chat.php">Messages</a></li>
            <li><a href="profile.php">Profil</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
    <main class="feed content">
        <header class="feed-header"><p class="eyebrow">TON ESPACE</p><h1>Fil d’actualité</h1><p>Partage un moment avec ta communauté.</p></header>
        <?php if ($error !== ''): ?><p class="error" role="alert"><?= $e($error) ?></p><?php elseif (isset($_GET['posted'])): ?><p class="success" role="status">Publication ajoutée.</p><?php endif; ?>
        <section class="composer card" aria-labelledby="composer-title">
            <h2 id="composer-title">Créer une publication</h2>
            <form action="create_post.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $e(csrf_token()) ?>">
                <label class="sr-only" for="post-content">Texte de la publication</label>
                <textarea id="post-content" name="content" maxlength="8000" rows="4" placeholder="Quoi de neuf, <?= $e($_SESSION['username'] ?? '') ?> ?"></textarea>
                <div class="composer-actions"><label class="file-picker" for="post-media">Ajouter une photo ou vidéo</label><input id="post-media" name="media" type="file" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime"><button type="submit">Publier</button></div>
                <p class="hint">Texte seul ou média avec une légende · 25 Mo maximum.</p>
            </form>
        </section>
        <section class="feed-list" aria-label="Publications récentes">
            <?php if (!$posts): ?><div class="empty-state card"><h2>Le fil commence ici</h2><p>Publie une photo, une vidéo ou une note pour lancer la conversation.</p></div><?php endif; ?>
            <?php foreach ($posts as $post): ?>
                <article class="post card" id="post-<?= (int) $post['id'] ?>">
                    <header class="post-header"><div class="avatar" aria-hidden="true">@</div><div><strong><?= $e($post['username']) ?></strong><time><?= $e(date('d/m/Y à H:i', strtotime($post['created_at']))) ?></time></div></header>
                    <?php if ($post['content'] !== ''): ?><p class="post-content"><?= nl2br($e($post['content'])) ?></p><?php endif; ?>
                    <?php if ($post['media_path'] !== null && $post['media_type'] === 'image'): ?><img class="post-media" src="media.php?post=<?= (int) $post['id'] ?>" alt="Photo publiée par <?= $e($post['username']) ?>" loading="lazy">
                    <?php elseif ($post['media_path'] !== null && $post['media_type'] === 'video'): ?><video class="post-media" src="media.php?post=<?= (int) $post['id'] ?>" controls preload="metadata" aria-label="Vidéo publiée par <?= $e($post['username']) ?>"></video><?php endif; ?>
                    <div class="comments"><h3>Notes et commentaires</h3>
                        <?php foreach ($commentsByPost[$post['id']] ?? [] as $comment): ?><div class="comment"><strong><?= $e($comment['username']) ?></strong><span><?= nl2br($e($comment['content'])) ?></span><time><?= $e(date('d/m/Y H:i', strtotime($comment['created_at']))) ?></time></div><?php endforeach; ?>
                        <form class="comment-form" action="add_comment.php" method="post"><input type="hidden" name="csrf_token" value="<?= $e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>"><label class="sr-only" for="comment-<?= (int) $post['id'] ?>">Ajouter une note ou un commentaire</label><input id="comment-<?= (int) $post['id'] ?>" name="content" maxlength="2000" placeholder="Écrire une note ou un commentaire…" required><button type="submit">Envoyer</button></form>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </main>
</div>
</body>
</html>
