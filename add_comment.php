<?php
require 'security.php';
require_login();
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token()) {
    http_response_code(403);
    exit('Requête invalide. Rechargez la page et réessayez.');
}
$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
$content = trim((string) ($_POST['content'] ?? ''));
if (!$postId || $content === '' || strlen($content) > 2000) {
    header('Location: dashboard.php?error=comment');
    exit;
}
$statement = $pdo->prepare('INSERT INTO post_comments (post_id, user_id, content) SELECT id, ?, ? FROM posts WHERE id = ?');
$statement->execute([$_SESSION['user_id'], $content, $postId]);
header('Location: dashboard.php#post-' . $postId);
exit;
