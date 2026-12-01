<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo);

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
    $stmt->execute([$id]);
    echo "success";
}
?>