<?php
require 'security.php';
require_login();
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token()) {
    http_response_code(403);
    exit('Requête invalide. Rechargez la page et réessayez.');
}
$type = ($_POST['type'] ?? '') === 'group' ? 'group' : 'direct';
$title = trim((string) ($_POST['title'] ?? ''));
$memberIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['members'] ?? [])), static function ($id) { return $id > 0; })));
$memberIds = array_values(array_diff($memberIds, [(int) $_SESSION['user_id']]));
if (($type === 'direct' && count($memberIds) !== 1) || ($type === 'group' && count($memberIds) < 2) || strlen($title) > 100) {
    header('Location: chat.php?error=members');
    exit;
}
$marks = implode(',', array_fill(0, count($memberIds), '?'));
$check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id IN ($marks)");
$check->execute($memberIds);
if ((int) $check->fetchColumn() !== count($memberIds)) {
    header('Location: chat.php?error=members');
    exit;
}
try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare('INSERT INTO conversations (title, type, created_by) VALUES (?, ?, ?)');
    $statement->execute([$type === 'group' && $title !== '' ? $title : null, $type, $_SESSION['user_id']]);
    $conversationId = (int) $pdo->lastInsertId();
    $addMember = $pdo->prepare('INSERT INTO conversation_members (conversation_id, user_id) VALUES (?, ?)');
    $addMember->execute([$conversationId, $_SESSION['user_id']]);
    foreach ($memberIds as $memberId) $addMember->execute([$conversationId, $memberId]);
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('ChatApp conversation creation failed: ' . $exception->getMessage());
    header('Location: chat.php?error=create');
    exit;
}
header('Location: chat.php?conversation=' . $conversationId);
exit;
