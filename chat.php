<?php
require 'security.php';
require_login();
require 'db.php';
$userId = (int) $_SESSION['user_id'];
$statement = $pdo->prepare(
    'SELECT c.id, c.type, c.title, c.created_at,
            GROUP_CONCAT(DISTINCT CASE WHEN u.id <> ? THEN u.username END ORDER BY u.username SEPARATOR ", ") AS participants
     FROM conversations c
     INNER JOIN conversation_members mine ON mine.conversation_id = c.id AND mine.user_id = ?
     INNER JOIN conversation_members cm ON cm.conversation_id = c.id
     INNER JOIN users u ON u.id = cm.user_id
     GROUP BY c.id ORDER BY c.created_at DESC'
);
$statement->execute([$userId, $userId]);
$conversations = $statement->fetchAll();
$selectedId = filter_input(INPUT_GET, 'conversation', FILTER_VALIDATE_INT);
$selected = null;
foreach ($conversations as $conversation) if ((int) $conversation['id'] === (int) $selectedId) $selected = $conversation;
if (!$selected && $conversations) $selected = $conversations[0];
$usersStatement = $pdo->prepare('SELECT id, username FROM users WHERE id <> ? ORDER BY username');
$usersStatement->execute([$userId]);
$users = $usersStatement->fetchAll();
$e = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$notice = ($_GET['error'] ?? '') === 'members' ? 'Vérifie le nombre de membres : une personne pour une discussion privée, au moins deux pour un groupe.' : ((
    ($_GET['error'] ?? '') === 'create') ? 'La discussion n’a pas pu être créée.' : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Messages — ChatHub</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="hub-container">
    <nav class="sidebar" aria-label="Navigation principale"><h2>ChatHub</h2><ul><li><a href="dashboard.php">Accueil</a></li><li><a href="chat.php" aria-current="page">Messages</a></li><li><a href="profile.php">Profil</a></li><li><a href="logout.php">Déconnexion</a></li></ul></nav>
    <main class="messages-layout">
        <aside class="conversation-panel">
            <h1>Messages</h1>
            <?php if ($notice !== ''): ?><p class="error" role="alert"><?= $e($notice) ?></p><?php endif; ?>
            <h2>Discussions</h2>
            <ul class="conversation-list">
                <?php foreach ($conversations as $conversation): $label = $conversation['type'] === 'group' ? ($conversation['title'] ?: $conversation['participants']) : $conversation['participants']; ?>
                    <li><a class="conversation-link<?= $selected && $selected['id'] === $conversation['id'] ? ' active' : '' ?>" href="chat.php?conversation=<?= (int) $conversation['id'] ?>"><strong><?= $e($label ?: 'Discussion') ?></strong><span><?= $conversation['type'] === 'group' ? 'Groupe' : 'Privée' ?></span></a></li>
                <?php endforeach; ?>
                <?php if (!$conversations): ?><li class="hint">Aucune discussion. Commence avec une personne ou crée un groupe.</li><?php endif; ?>
            </ul>
            <details class="new-chat"><summary>Nouvelle discussion</summary>
                <?php if (!$users): ?><p class="hint">Aucun autre membre pour le moment.</p><?php else: ?>
                <form action="create_conversation.php" method="post" class="new-chat-form">
                    <input type="hidden" name="csrf_token" value="<?= $e(csrf_token()) ?>">
                    <label for="conversation-type">Type</label><select name="type" id="conversation-type"><option value="direct">Discussion privée</option><option value="group">Groupe</option></select>
                    <label for="conversation-title">Nom du groupe (facultatif)</label><input id="conversation-title" name="title" maxlength="100" placeholder="Ex. Équipe projet">
                    <fieldset><legend>Choisir les membres</legend><p class="hint">Une personne pour une discussion privée ; deux personnes ou plus pour un groupe.</p><?php foreach ($users as $user): ?><label class="member-option"><input type="checkbox" name="members[]" value="<?= (int) $user['id'] ?>"><span><?= $e($user['username']) ?></span></label><?php endforeach; ?></fieldset>
                    <button type="submit">Créer la discussion</button>
                </form><?php endif; ?>
            </details>
        </aside>
        <section class="chat-container" aria-label="Conversation">
            <?php if ($selected): $selectedLabel = $selected['type'] === 'group' ? ($selected['title'] ?: $selected['participants']) : $selected['participants']; ?>
                <header class="chat-title"><div><p class="eyebrow"><?= $selected['type'] === 'group' ? 'GROUPE' : 'DISCUSSION PRIVÉE' ?></p><h2><?= $e($selectedLabel ?: 'Discussion') ?></h2><p><?= $selected['type'] === 'group' ? $e($selected['participants']) : 'Conversation entre vous deux' ?></p></div></header>
                <div id="chat-status" class="status" role="status" aria-live="polite"></div><div id="chat-box" class="chat-box" aria-live="polite"></div>
                <form id="message-form" class="message-form" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $e(csrf_token()) ?>"><input type="hidden" name="conversation_id" value="<?= (int) $selected['id'] ?>">
                    <label class="sr-only" for="message">Message</label><textarea id="message" name="content" maxlength="2000" rows="2" placeholder="Écrire un message…"></textarea>
                    <label class="file-picker" for="media">Photo ou vidéo (25 Mo max.)</label><input id="media" name="media" type="file" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime"><button id="send-button" type="submit">Envoyer</button>
                </form>
            <?php else: ?><div class="empty-state"><h2>À toi de commencer</h2><p>Choisis une personne ou crée un groupe pour ouvrir une discussion.</p></div><?php endif; ?>
        </section>
    </main>
</div>
<?php if ($selected): ?><script src="chat.js" defer></script><?php endif; ?>
</body></html>
