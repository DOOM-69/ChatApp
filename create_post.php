<?php
require 'security.php';
require_login();
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token()) {
    http_response_code(403);
    exit('Requête invalide. Rechargez la page et réessayez.');
}
$content = trim((string) ($_POST['content'] ?? ''));
if (strlen($content) > 8000) {
    header('Location: dashboard.php?error=length');
    exit;
}
$media = null;
$upload = $_FILES['media'] ?? null;
if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    require 'upload_media.php';
    try {
        $media = store_media_upload($upload, 'posts');
    } catch (RuntimeException $exception) {
        header('Location: dashboard.php?error=upload');
        exit;
    }
}
if ($content === '' && $media === null) {
    header('Location: dashboard.php?error=empty');
    exit;
}
try {
    $statement = $pdo->prepare('INSERT INTO posts (user_id, content, media_path, media_type) VALUES (?, ?, ?, ?)');
    $statement->execute([$_SESSION['user_id'], $content, $media['path'] ?? null, $media['type'] ?? null]);
} catch (PDOException $exception) {
    if ($media && is_file(__DIR__ . '/' . $media['path'])) unlink(__DIR__ . '/' . $media['path']);
    error_log('ChatApp post creation failed: ' . $exception->getMessage());
    header('Location: dashboard.php?error=save');
    exit;
}
header('Location: dashboard.php?posted=1');
exit;
