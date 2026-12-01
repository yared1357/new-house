<?php
require_once 'admin/includes/db.php';

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(255) AFTER email");
    echo "Successfully added 'google_id' column to 'users' table.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'google_id' already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>