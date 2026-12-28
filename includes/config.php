<?php
// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: 'localhost';
$username = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: '';
$database = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'ott_platform';
$port = (int) (getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: 3306);

// Create connection
try {
    $conn = new mysqli($host, $username, $password, $database, $port);
} catch (mysqli_sql_exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    echo "<h2>Cannot connect to the database</h2><ul>";
    // Shows only whether each setting exists, never its value
    foreach (['HOST', 'PORT', 'USER', 'PASSWORD', 'NAME'] as $key) {
        $alt = 'MYSQL' . ($key === 'NAME' ? 'DATABASE' : $key);
        $found = getenv("DB_$key") ?: getenv($alt);
        echo "<li>DB_$key: " . ($found ? "set" : "NOT SET") . "</li>";
    }
    echo "</ul><p>Add the missing variables to the app service, then redeploy.</p>";
    exit;
}

// Set charset to utf8
$conn->set_charset("utf8mb4");

// Helper function to check for missing tables
if (!function_exists('checkMissingTables')) {
    function checkMissingTables() {
        global $conn;
        
        $required_tables = ['users', 'content', 'categories', 'media_files', 'banners', 'seasons'];
        $missing_tables = [];
        
        foreach ($required_tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result->num_rows == 0) {
                $missing_tables[] = $table;
                error_log("Missing table: $table");
            }
        }
        
        return $missing_tables;
    }
}

// Main database schema check function
if (!function_exists('checkDatabaseSchema')) {
    function checkDatabaseSchema() {
        global $conn;
        
        // Check if status column exists in users table
        $result = $conn->query("SHOW COLUMNS FROM users LIKE 'status'");
        if ($result->num_rows == 0) {
            // Add the missing column
            $conn->query("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'");
            $conn->query("UPDATE users SET status = 'active' WHERE status IS NULL");
            error_log("Added status column to users table");
        }
        
        // Check for other missing tables
        $missing_tables = checkMissingTables();
        
        if (!empty($missing_tables)) {
            error_log("Missing tables detected: " . implode(', ', $missing_tables));
        }
    }
}

// Call the schema check function
checkDatabaseSchema();
?>