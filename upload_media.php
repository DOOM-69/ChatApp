<?php
function store_media_upload($file, $subdirectory)
{
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Sélectionnez un fichier valide.');
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > 25 * 1024 * 1024) {
        throw new RuntimeException('Le fichier doit faire au maximum 25 Mo.');
    }
    $allowed = [
        'image/jpeg' => ['jpg', 'image'], 'image/png' => ['png', 'image'],
        'image/gif' => ['gif', 'image'], 'image/webp' => ['webp', 'image'],
        'video/mp4' => ['mp4', 'video'], 'video/webm' => ['webm', 'video'],
        'video/quicktime' => ['mov', 'video'],
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Formats acceptés : JPEG, PNG, GIF, WebP, MP4, WebM ou MOV.');
    }
    $directory = __DIR__ . '/uploads/' . $subdirectory;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Le stockage des fichiers est indisponible.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime][0];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Impossible d’enregistrer le fichier.');
    }
    return ['path' => 'uploads/' . $subdirectory . '/' . $filename, 'type' => $allowed[$mime][1]];
}
