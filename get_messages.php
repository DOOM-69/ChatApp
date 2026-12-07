<?php
require 'security.php';
require_login(true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit(json_encode(['error' => 'Méthode non autorisée.'])); }
$conversationId = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT);
if (!$conversationId) { http_response_code(422); exit(json_encode(['error' => 'Choisissez une discussion.'])); }
require 'db.php';
$membership = $pdo->prepare('SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ?');
$membership->execute([$conversationId, $_SESSION['user_id']]);
if (!$membership->fetchColumn()) { http_response_code(404); exit(json_encode(['error' => 'Cette discussion est introuvable.'])); }
try {
    $statement = $pdo->prepare(
        'SELECT m.id, m.user_id, u.username, m.content, m.media_type, m.created_at
         FROM messages m INNER JOIN users u ON u.id = m.user_id
         WHERE m.conversation_id = ? ORDER BY m.id DESC LIMIT 100'
    );
    $statement->execute([$conversationId]);
    $messages = array_reverse($statement->fetchAll());
    foreach ($messages as &$message) $message['media_url'] = $message['media_type'] ? 'media.php?id=' . (int) $message['id'] : null;
    unset($message);
    echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('ChatApp message fetch failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Impossible de charger les messages. Vérifiez le schéma SQL.']);
}
