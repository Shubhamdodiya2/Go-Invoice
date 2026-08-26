<?php
/**
 * Database Migration: Add status column to payments table
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once __DIR__ . '/../config/database.php';
    
    // Check if column 'status' exists
    $stmt = $pdo->query("SHOW COLUMNS FROM `payments` LIKE 'status'");
    $column = $stmt->fetch();
    
    if (!$column) {
        // Alter table
        $pdo->exec("ALTER TABLE `payments` ADD COLUMN `status` ENUM('pending', 'verified', 'rejected') DEFAULT 'verified' AFTER `payment_method`");
        echo "Migration Success: Added 'status' column to 'payments' table.\n";
    } else {
        echo "Migration Check: 'status' column already exists in 'payments' table.\n";
    }
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
}
?>
