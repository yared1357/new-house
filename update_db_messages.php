<?php
require_once 'admin/includes/db.php';

try {
    $pdo->exec("ALTER TABLE contact_messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0");
    echo "Successfully added 'is_read' column to 'contact_messages' table.";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column 'is_read' already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>