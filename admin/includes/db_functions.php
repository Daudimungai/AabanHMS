<?php
/**
 * Database Helper Functions
 * 
 * This file contains common database functions to be used across all admin pages.
 * It provides a clean interface for executing database queries while preventing
 * 'Commands out of sync' errors by properly managing the connection state.
 */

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
        while ($conn->more_results()) {
            $conn->next_result();
            if ($result = $conn->store_result()) {
                $result->free();
            }
        }
        return $conn;
    }
    
    // Include database configuration
    require_once __DIR__ . '/../../config/database.php';
    
    // Create new connection
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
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
    if ($conn === false) {
        return false;
    }
    
    // Clean up any pending results
    while ($conn->more_results()) {
        $conn->next_result();
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
    
    // If no parameters, use simple query
    if (empty($params)) {
        $result = $conn->query($sql);
        if ($result === false) {
            error_log("Query failed: " . $conn->error . "\nQuery: " . $sql);
            return false;
        }
        
        // For SELECT, SHOW, DESCRIBE, EXPLAIN and other result set returning queries
        if ($result instanceof mysqli_result) {
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
            return $rows;
        }
        
        // For INSERT, UPDATE, DELETE, etc.
        return $conn->affected_rows;
    }
    
    // Use prepared statement for parameterized queries
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Prepare failed: " . $conn->error . "\nQuery: " . $sql);
        return false;
    }
    
    // Bind parameters if provided
    if (!empty($params) && !empty($types)) {
        // Convert all parameters to strings to avoid reference issues
        $params = array_map('strval', $params);
        
        // Bind parameters by reference
        $bindParams = [];
        $bindParams[] = $types;
        
        $n = count($params);
        for ($i = 0; $i < $n; $i++) {
            $bindParams[] = &$params[$i];
        }
        
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }
    
    // Execute the statement
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error . "\nQuery: " . $sql);
        $stmt->close();
        return false;
    }
    
    // For SELECT, SHOW, DESCRIBE, EXPLAIN, etc.
    $result = $stmt->get_result();
    if ($result instanceof mysqli_result) {
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $result->free();
        $stmt->close();
        return $rows;
    }
    
    // For INSERT, UPDATE, DELETE, etc.
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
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
    $result = dbQuery($sql, $params, $types);
    if ($result === false || empty($result)) {
        return null;
    }
    
    // If we have rows, return the first column of the first row
    if (is_array($result) && !empty($result[0])) {
        return reset($result[0]);
    }
    
    return null;
}

/**
 * Begin a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbBeginTransaction() {
    $conn = getDbConnection();
    if ($conn === false) {
        return false;
    }
    
    // Clean up any pending results
    while ($conn->more_results()) {
        $conn->next_result();
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
    
    return $conn->begin_transaction();
}

/**
 * Roll back a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbRollback() {
    $conn = getDbConnection();
    if ($conn === false) {
        return false;
    }
    
    $result = $conn->rollback();
    
    // Clean up any remaining results
    while ($conn->more_results()) {
        $conn->next_result();
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
    
    return $result;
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
 * Escape a string for use in SQL queries
 * 
 * @param string $value The string to escape
 * @return string The escaped string
 */
function dbEscape($value) {
    $conn = getDbConnection();
    return $conn ? $conn->real_escape_string($value) : '';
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
    if ($result === false || empty($result)) {
        return null;
    }
    
    return $result[0] ?? null;
}

/**
 * Commit a transaction
 * 
 * @return bool True on success, false on failure
 */
function dbCommit() {
    $conn = getDbConnection();
    if ($conn === false) {
        return false;
    }
    
    $result = $conn->commit();
    
    // Clean up any remaining results
    while ($conn->more_results()) {
        $conn->next_result();
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
    
    return $result;
}
?>
