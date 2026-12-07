<?php
require 'security.php';
require_login(true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée.']);
    exit;
}

require 'db.php';
try {
    $statement = $pdo->query(
        'SELECT m.id, m.user_id, u.username, m.content, m.media_path, m.media_type, m.created_at
         FROM messages AS m
         INNER JOIN users AS u ON u.id = m.user_id
         ORDER BY m.id DESC
         LIMIT 100'
    );
    $messages = array_reverse($statement->fetchAll());
    foreach ($messages as &$message) {
        if ($message['media_path'] !== null) {
            $message['media_url'] = 'media.php?id=' . (int) $message['id'];
        } else {
            $message['media_url'] = null;
        }
        unset($message['media_path']);
    }
    unset($message);
    echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('ChatApp message fetch failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Impossible de charger les messages. Vérifiez le schéma SQL.']);
}
