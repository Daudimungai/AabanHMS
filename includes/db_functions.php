<?php
/**
 * Database Helper Functions
 * 
 * This file contains common database functions to be used across all pages.
 */

// Include the config file
require_once __DIR__ . '/config.php';

/**
 * Get a database connection
 * 
 * @return mysqli|false Returns a database connection or false on failure
 */
function getDbConnection() {
    static $conn = null;
    
    // Return existing connection if available
    if ($conn !== null) {
        // Clean up any pending results
        while ($conn->more_results() && $conn->next_result()) {
            $result = $conn->store_result();
            if ($result instanceof mysqli_result) {
                $result->free();
            }
        }
        return $conn;
    }
    
    // Create new connection
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        error_log("Connection failed: " . $conn->connect_error);
        return false;
    }
    
    // Set charset to ensure proper encoding
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

/**
 * Execute a query and return the result set
 * 
 * @param string $sql SQL query to execute
 * @param array $params Parameters for prepared statement
 * @param string $types Parameter types (e.g., 'ssi' for string, string, integer)
 * @return array|int|false Returns result set, affected rows, or false on failure
 */
function dbQuery($sql, $params = [], $types = '') {
    $conn = getDbConnection();
    if (!$conn) return false;
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return false;
    }
    
    // Bind parameters if any
    if (!empty($params)) {
        if (empty($types)) {
            $types = str_repeat('s', count($params)); // Default to string type
        }
        $stmt->bind_param($types, ...$params);
    }
    
    // Execute query
    $result = $stmt->execute();
    
    if ($result === false) {
        error_log("Query failed: (" . $stmt->errno . ") " . $stmt->error);
        $stmt->close();
        return false;
    }
    
    // For SELECT, SHOW, DESCRIBE or EXPLAIN queries
    if ($stmt->result_metadata()) {
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    } 
    // For INSERT, UPDATE, DELETE, etc.
    else {
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        return $affectedRows;
    }
}

/**
 * Get a single row from a query
 * 
 * @param string $sql SQL query to execute
 * @param array $params Parameters for prepared statement
 * @param string $types Parameter types (e.g., 'ssi' for string, string, integer)
 * @return array|null Associative array representing the row, or null if no result
 */
function dbGetRow($sql, $params = [], $types = '') {
    $result = dbQuery($sql, $params, $types);
    if (is_array($result) && !empty($result)) {
        return $result[0];
    }
    return null;
}

/**
 * Get a single value from a query
 * 
 * @param string $sql SQL query to execute
 * @param array $params Parameters for prepared statement
 * @param string $types Parameter types (e.g., 'ssi' for string, string, integer)
 * @return mixed The first column of the first row, or null if no result
 */
function dbGetValue($sql, $params = [], $types = '') {
    $row = dbGetRow($sql, $params, $types);
    if ($row) {
        return reset($row); // Get first column value
    }
    return null;
}

/**
 * Escape a string for use in SQL queries
 * 
 * @param string $value The string to escape
 * @return string The escaped string
 */
function dbEscape($value) {
    $conn = getDbConnection();
    if (!$conn) return '';
    return $conn->real_escape_string($value);
}

/**
 * Get the last insert ID
 * 
 * @return int The last insert ID
 */
function dbLastInsertId() {
    $conn = getDbConnection();
    return $conn ? $conn->insert_id : 0;
}

/**
 * Begin a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbBeginTransaction() {
    $conn = getDbConnection();
    if (!$conn) return false;
    
    // Check if we're already in a transaction
    if ($conn->autocommit(false)) {
        return $conn->begin_transaction();
    }
    return false;
}

/**
 * Commit a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbCommit() {
    $conn = getDbConnection();
    if (!$conn) return false;
    
    $result = $conn->commit();
    $conn->autocommit(true); // Turn autocommit back on
    return $result;
}

/**
 * Roll back a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbRollback() {
    $conn = getDbConnection();
    if (!$conn) return false;
    
    $result = $conn->rollback();
    $conn->autocommit(true); // Turn autocommit back on
    return $result;
}
?>
