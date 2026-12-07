<?php
require 'security.php';
require_login(true);
header('Content-Type: application/json; charset=utf-8');

function fail_request($message, $status)
{
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail_request('Méthode non autorisée.', 405);
}
if (!valid_csrf_token()) {
    fail_request('La session a expiré. Rechargez la page.', 403);
}

$content = trim((string) ($_POST['content'] ?? ''));
if (strlen($content) > 8000) {
    fail_request('Le message dépasse la longueur autorisée.', 422);
}

$mediaPath = null;
$mediaType = null;
$hasUpload = isset($_FILES['media']) && $_FILES['media']['error'] !== UPLOAD_ERR_NO_FILE;

if ($hasUpload) {
    $file = $_FILES['media'];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        fail_request('Le fichier n’a pas pu être reçu.', 400);
    }
    if ($file['size'] < 1 || $file['size'] > 25 * 1024 * 1024) {
        fail_request('Le fichier doit faire au maximum 25 Mo.', 413);
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => ['jpg', 'image'],
        'image/png' => ['png', 'image'],
        'image/gif' => ['gif', 'image'],
        'image/webp' => ['webp', 'image'],
        'video/mp4' => ['mp4', 'video'],
        'video/webm' => ['webm', 'video'],
        'video/quicktime' => ['mov', 'video'],
    ];
    if (!isset($allowed[$mime])) {
        fail_request('Format refusé. Utilisez une image JPEG, PNG, GIF, WebP ou une vidéo MP4, WebM, MOV.', 415);
    }

    $directory = __DIR__ . '/uploads/media';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        fail_request('Le stockage des fichiers est indisponible.', 500);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime][0];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        fail_request('Impossible d’enregistrer le fichier.', 500);
    }
    $mediaPath = 'uploads/media/' . $filename;
    $mediaType = $allowed[$mime][1];
}

if ($content === '' && !$hasUpload) {
    fail_request('Écrivez un message ou choisissez un fichier.', 422);
}

require 'db.php';
try {
    $statement = $pdo->prepare(
        'INSERT INTO messages (user_id, content, media_path, media_type) VALUES (?, ?, ?, ?)'
    );
    $statement->execute([$_SESSION['user_id'], $content, $mediaPath, $mediaType]);
} catch (PDOException $exception) {
    if ($mediaPath !== null && is_file(__DIR__ . '/' . $mediaPath)) {
        unlink(__DIR__ . '/' . $mediaPath);
    }
    error_log('ChatApp message insert failed: ' . $exception->getMessage());
    fail_request('Le message n’a pas pu être enregistré. Vérifiez le schéma SQL.', 500);
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
