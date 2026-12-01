<?php
require_once 'admin/includes/db.php';
$stmt = $pdo->query("DESCRIBE users");
while ($row = $stmt->fetch()) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
?>