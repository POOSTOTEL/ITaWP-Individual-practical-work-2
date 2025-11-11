<?php
class Database {
    public static function getConnection() {
        try {
            $conn = new PDO(
                "mysql:host=db;dbname=api_db;charset=utf8mb4",
                "user", 
                "password",
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            return $conn;
        } catch(PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            throw new Exception("Database error");
        }
    }
}
?>