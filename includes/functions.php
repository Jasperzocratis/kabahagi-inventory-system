<?php
/**
 * Helper Functions
 * Kabahagi System
 */

require_once __DIR__ . '/db.php';

/**
 * Get current balance for consumable item
 * @param int $item_id
 * @return float
 */
function getConsumableBalance($item_id) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    $query = "SELECT balance_after FROM consumable_transactions 
              WHERE item_id = $item_id 
              ORDER BY transaction_date DESC, id DESC 
              LIMIT 1";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (float)$row['balance_after'];
    }
    
    return 0;
}

/**
 * Get current balance for reusable item
 * @param int $item_id
 * @return int
 */
function getReusableBalance($item_id) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    $query = "SELECT balance_after FROM reusable_transactions 
              WHERE item_id = $item_id 
              ORDER BY transaction_date DESC, id DESC 
              LIMIT 1";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int)$row['balance_after'];
    }
    
    return 0;
}

/**
 * Get item information
 * @param int $item_id
 * @return array|null
 */
function getItem($item_id) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    $query = "SELECT * FROM items WHERE id = $item_id LIMIT 1";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Get all items by type
 * @param string $type 'consumable' or 'reusable'
 * @return array
 */
function getItemsByType($type) {
    $conn = getDBConnection();
    $type = escapeString($type);
    
    $query = "SELECT * FROM items WHERE item_type = '$type' ORDER BY item_name";
    $result = $conn->query($query);
    
    $items = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
    
    return $items;
}

/**
 * Get beneficiary by ID or name
 * @param mixed $identifier ID or name
 * @return array|null
 */
function getBeneficiary($identifier) {
    $conn = getDBConnection();
    
    if (is_numeric($identifier)) {
        $query = "SELECT * FROM beneficiaries WHERE id = " . (int)$identifier . " LIMIT 1";
    } else {
        $name = escapeString($identifier);
        $query = "SELECT * FROM beneficiaries WHERE name = '$name' LIMIT 1";
    }
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Add or get beneficiary
 * @param string $name
 * @return int beneficiary ID
 */
function addOrGetBeneficiary($name) {
    $beneficiary = getBeneficiary($name);
    
    if ($beneficiary) {
        return $beneficiary['id'];
    }
    
    $conn = getDBConnection();
    $name = escapeString($name);
    
    $query = "INSERT INTO beneficiaries (name) VALUES ('$name')";
    if ($conn->query($query)) {
        return $conn->insert_id;
    }
    
    return 0;
}

/**
 * Get user by ID or username
 * @param mixed $identifier ID or username
 * @return array|null
 */
function getUser($identifier) {
    $conn = getDBConnection();
    
    if (is_numeric($identifier)) {
        $query = "SELECT * FROM users WHERE id = " . (int)$identifier . " LIMIT 1";
    } else {
        $username = escapeString($identifier);
        $query = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    }
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Format date for display
 * @param string $date
 * @return string
 */
function formatDate($date) {
    return date('m/d/Y', strtotime($date));
}

/**
 * Format datetime for display
 * @param string $datetime
 * @return string
 */
function formatDateTime($datetime) {
    return date('m/d/Y h:i A', strtotime($datetime));
}











