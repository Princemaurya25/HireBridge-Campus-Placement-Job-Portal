<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hirebridge');

try {
    // Create PDO connection with options for safety
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Elegant error handling for developer/user
    die("<div style='font-family: sans-serif; padding: 20px; background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; border-radius: 6px; margin: 20px;'>
        <h3 style='margin: 0 0 10px 0;'>Database Connection Failed</h3>
        <p style='margin: 0;'>Please check your MySQL server settings and make sure database <strong>" . htmlspecialchars(DB_NAME) . "</strong> is imported from <code>schema.sql</code>.</p>
        <small style='display: block; margin-top: 10px; color: #7f1d1d;'>Error details: " . htmlspecialchars($e->getMessage()) . "</small>
    </div>");
}
?>
