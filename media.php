<?php
require 'security.php';
require_login();

function media_not_found()
{
    http_response_code(404);
    exit('Fichier introuvable.');
}

require 'db.php';

$relativePath = null;
$mime = null;
if (isset($_GET['profile']) && $_GET['profile'] === '1') {
    $statement = $pdo->prepare('SELECT profile_pic FROM users WHERE id = ?');
    $statement->execute([$_SESSION['user_id']]);
    $profilePic = (string) $statement->fetchColumn();
    $legacyPattern = '#^uploads/[A-Za-z0-9_-][A-Za-z0-9._-]*\\.(?:jpe?g|png|gif|webp)$#i';
    $newPattern = '#^uploads/profiles/[a-f0-9]{32}\\.(?:jpg|png|gif|webp)$#i';
    if (!preg_match($legacyPattern, $profilePic) && !preg_match($newPattern, $profilePic)) {
        media_not_found();
    }
    $relativePath = $profilePic;
} elseif (isset($_GET['post']) && ctype_digit((string) $_GET['post'])) {
    $statement = $pdo->prepare('SELECT media_path, media_type FROM posts WHERE id = ?');
    $statement->execute([(int) $_GET['post']]);
    $post = $statement->fetch();
    if (!$post || !is_string($post['media_path'])) media_not_found();
    $relativePath = $post['media_path'];
    $mimeByExtension = [
        'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
    ];
    if (!preg_match('#^uploads/posts/[a-f0-9]{32}\\.(jpg|png|gif|webp|mp4|webm|mov)$#i', $relativePath, $matches)) media_not_found();
    $mime = $mimeByExtension[strtolower($matches[1])];
    if (($post['media_type'] === 'image' && strpos($mime, 'image/') !== 0)
        || ($post['media_type'] === 'video' && strpos($mime, 'video/') !== 0)) media_not_found();
} elseif (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $statement = $pdo->prepare(
        'SELECT m.media_path, m.media_type FROM messages m
         INNER JOIN conversation_members cm ON cm.conversation_id = m.conversation_id
         WHERE m.id = ? AND cm.user_id = ?'
    );
    $statement->execute([(int) $_GET['id'], $_SESSION['user_id']]);
    $media = $statement->fetch();
    if (!$media || !is_string($media['media_path'])) {
        media_not_found();
    }
    $relativePath = $media['media_path'];
    $mimeByExtension = [
        'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
    ];
    if (!preg_match('#^uploads/media/[a-f0-9]{32}\\.(jpg|png|gif|webp|mp4|webm|mov)$#i', $relativePath, $matches)) {
        media_not_found();
    }
    $mime = $mimeByExtension[strtolower($matches[1])];
    if (($media['media_type'] === 'image' && strpos($mime, 'image/') !== 0)
        || ($media['media_type'] === 'video' && strpos($mime, 'video/') !== 0)) {
        media_not_found();
    }
} else {
    media_not_found();
}

$absolutePath = __DIR__ . '/' . $relativePath;
if (!is_file($absolutePath) || !is_readable($absolutePath)) {
    media_not_found();
}
if ($mime === null) {
    $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
    $mime = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'webp' => 'image/webp',
    ][$extension] ?? null;
}
if ($mime === null) {
    media_not_found();
}

$size = filesize($absolutePath);
$start = 0;
$end = $size - 1;
$status = 200;
if (isset($_SERVER['HTTP_RANGE'])) {
    if (!preg_match('/^bytes=(\\d*)-(\\d*)$/', $_SERVER['HTTP_RANGE'], $range)
        || ($range[1] === '' && $range[2] === '')) {
        header("Content-Range: bytes */{$size}");
        http_response_code(416);
        exit;
    }
    if ($range[1] === '') {
        $length = (int) $range[2];
        $start = max(0, $size - $length);
    } else {
        $start = (int) $range[1];
    }
    if ($range[2] !== '' && $range[1] !== '') {
        $end = (int) $range[2];
    }
    if ($start > $end || $start >= $size) {
        header("Content-Range: bytes */{$size}");
        http_response_code(416);
        exit;
    }
    $end = min($end, $size - 1);
    $status = 206;
}

http_response_code($status);
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
header('Accept-Ranges: bytes');
header('Content-Length: ' . ($end - $start + 1));
if ($status === 206) {
    header("Content-Range: bytes {$start}-{$end}/{$size}");
}
$handle = fopen($absolutePath, 'rb');
if ($handle === false) {
    media_not_found();
}
fseek($handle, $start);
$remaining = $end - $start + 1;
while ($remaining > 0 && !feof($handle)) {
    $chunk = fread($handle, min(8192, $remaining));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    $remaining -= strlen($chunk);
}
fclose($handle);
