<?php
header("Content-Type: text/plain");
require_once 'config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    echo "Database connection: SUCCESS\n";
    
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . implode(', ', $tables) . "\n";
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM api_keys");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "API keys in database: " . $result['count'] . "\n";
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM coupons");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Coupons in database: " . $result['count'] . "\n";
    
} catch (Exception $e) {
    echo "Database connection: FAILED\n";
    echo "Error: " . $e->getMessage() . "\n";
}
?>