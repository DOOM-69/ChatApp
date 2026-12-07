<?php
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'chat_app';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('ChatApp database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    if (in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['send_message.php', 'get_messages.php', 'media.php'], true)) {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['error' => 'Impossible de joindre la base de données.']));
    }
    exit('Impossible de joindre la base de données. Vérifiez la configuration.');
}
