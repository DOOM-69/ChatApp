<?php
include('config.php');
session_start();

if (isset($_POST['content']) && !empty($_POST['content'])) {
    $user_id = $_SESSION['user_id'];
    $content = $_POST['content'];

    $sql = "INSERT INTO messages (user_id, content) VALUES (:user_id, :content)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $user_id, 'content' => $content]);
}
?>
