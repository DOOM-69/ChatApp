<?php
require 'security.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token()) {
    http_response_code(403);
    exit('Requête invalide. Rechargez la page et réessayez.');
}
if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
    header('Location: profile.php?error=upload');
    exit;
}

$file = $_FILES['profile_pic'];
if (!is_uploaded_file($file['tmp_name']) || $file['size'] < 1 || $file['size'] > 5 * 1024 * 1024) {
    header('Location: profile.php?error=upload');
    exit;
}
$types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
if (!isset($types[$mime])) {
    header('Location: profile.php?error=type');
    exit;
}

$directory = __DIR__ . '/uploads/profiles';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    http_response_code(500);
    exit('Le stockage des fichiers est indisponible.');
}
$filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
    http_response_code(500);
    exit('Impossible d’enregistrer la photo.');
}

require 'db.php';
$path = 'uploads/profiles/' . $filename;
$statement = $pdo->prepare('UPDATE users SET profile_pic = ? WHERE id = ?');
$statement->execute([$path, $_SESSION['user_id']]);
header('Location: profile.php');
exit;
