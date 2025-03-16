<?php
include('config.php');
header('Content-Type: application/json');

$sql = "SELECT * FROM messages ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($messages);
?>
