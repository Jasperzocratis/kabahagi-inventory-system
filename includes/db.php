<?php
/**
 * Database Connection File
 * Kabahagi System
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kabahagi_system');

/**
 * Get database connection
 * @return mysqli|null
 */
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
    }
    
    return $conn;
}

/**
 * Close database connection
 */
function closeDBConnection() {
    $conn = getDBConnection();
    if ($conn) {
        $conn->close();
    }
}

/**
 * Execute query with error handling
 * @param string $query
 * @return mysqli_result|bool
 */
function executeQuery($query) {
    $conn = getDBConnection();
    $result = $conn->query($query);
    
    if (!$result) {
        error_log("Query Error: " . $conn->error);
        return false;
    }
    
    return $result;
}

/**
 * Get last insert ID
 * @return int
 */
function getLastInsertId() {
    $conn = getDBConnection();
    return $conn->insert_id;
}

/**
 * Escape string for SQL
 * @param string $string
 * @return string
 */
function escapeString($string) {
    $conn = getDBConnection();
    return $conn->real_escape_string($string);
}











