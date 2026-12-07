<?php
require 'security.php';
require_login(true);
header('Content-Type: application/json; charset=utf-8');
function fail_request($message, $status) { http_response_code($status); echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail_request('Méthode non autorisée.', 405);
if (!valid_csrf_token()) fail_request('La session a expiré. Rechargez la page.', 403);
$conversationId = filter_input(INPUT_POST, 'conversation_id', FILTER_VALIDATE_INT);
$content = trim((string) ($_POST['content'] ?? ''));
if (!$conversationId) fail_request('Choisissez une discussion.', 422);
if (strlen($content) > 2000) fail_request('Le message dépasse 2 000 caractères.', 422);
require 'db.php';
$membership = $pdo->prepare('SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ?');
$membership->execute([$conversationId, $_SESSION['user_id']]);
if (!$membership->fetchColumn()) fail_request('Cette discussion est introuvable.', 404);
$media = null;
$upload = $_FILES['media'] ?? null;
if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    require 'upload_media.php';
    try { $media = store_media_upload($upload, 'media'); }
    catch (RuntimeException $exception) { fail_request($exception->getMessage(), 422); }
}
if ($content === '' && $media === null) fail_request('Écrivez un message ou choisissez un fichier.', 422);
try {
    $statement = $pdo->prepare('INSERT INTO messages (conversation_id, user_id, content, media_path, media_type) VALUES (?, ?, ?, ?, ?)');
    $statement->execute([$conversationId, $_SESSION['user_id'], $content, $media['path'] ?? null, $media['type'] ?? null]);
} catch (PDOException $exception) {
    if ($media && is_file(__DIR__ . '/' . $media['path'])) unlink(__DIR__ . '/' . $media['path']);
    error_log('ChatApp message insert failed: ' . $exception->getMessage());
    fail_request('Le message n’a pas pu être enregistré. Vérifiez le schéma SQL.', 500);
}
echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
