<?php
/**
 * Notification System
 * Logs and manages system notifications
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Create a notification
 * @param string $type Type of notification (item, beneficiary, transaction, user, system)
 * @param string $action Action performed (create, update, delete, receipt, release, borrow, return)
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $entity_type Optional entity type
 * @param int $entity_id Optional entity ID
 * @param string $entity_name Optional entity name
 * @param string $priority Priority level (low, medium, high)
 * @param int $created_by User ID who created the notification
 * @return bool Success status
 */
function createNotification($type, $action, $title, $message, $entity_type = null, $entity_id = null, $entity_name = null, $priority = 'medium', $created_by = null) {
    $conn = getDBConnection();
    
    if ($created_by === null) {
        $current_user = getCurrentUser();
        $created_by = $current_user ? $current_user['id'] : null;
    }
    
    $type = escapeString($type);
    $action = escapeString($action);
    $title = escapeString($title);
    $message = escapeString($message);
    $entity_type = $entity_type ? escapeString($entity_type) : 'NULL';
    $entity_id = $entity_id ? (int)$entity_id : 'NULL';
    $entity_name = $entity_name ? "'" . escapeString($entity_name) . "'" : 'NULL';
    $priority = escapeString($priority);
    $created_by = $created_by ? (int)$created_by : 'NULL';
    
    $query = "INSERT INTO notifications (type, action, title, message, entity_type, entity_id, entity_name, priority, created_by) 
              VALUES ('$type', '$action', '$title', '$message', " . 
              ($entity_type === 'NULL' ? 'NULL' : "'$entity_type'") . ", " .
              ($entity_id === 'NULL' ? 'NULL' : $entity_id) . ", " .
              ($entity_name === 'NULL' ? 'NULL' : $entity_name) . ", '$priority', " .
              ($created_by === 'NULL' ? 'NULL' : $created_by) . ")";
    
    return $conn->query($query);
}

/**
 * Log item deletion
 */
function logItemDelete($item_id, $item_name, $item_type) {
    createNotification(
        'item',
        'delete',
        'Item Deleted',
        "Item '$item_name' ($item_type) has been deleted from the system",
        'item',
        $item_id,
        $item_name,
        'high'
    );
}

/**
 * Log item update
 */
function logItemUpdate($item_id, $item_name, $changes = []) {
    $changes_text = !empty($changes) ? ' (' . implode(', ', $changes) . ')' : '';
    createNotification(
        'item',
        'update',
        'Item Updated',
        "Item '$item_name' has been updated$changes_text",
        'item',
        $item_id,
        $item_name,
        'medium'
    );
}

/**
 * Log beneficiary deletion
 */
function logBeneficiaryDelete($beneficiary_id, $beneficiary_name) {
    createNotification(
        'beneficiary',
        'delete',
        'Beneficiary Deleted',
        "Beneficiary '$beneficiary_name' has been deleted from the system",
        'beneficiary',
        $beneficiary_id,
        $beneficiary_name,
        'high'
    );
}

/**
 * Log beneficiary update
 */
function logBeneficiaryUpdate($beneficiary_id, $beneficiary_name, $changes = []) {
    $changes_text = !empty($changes) ? ' (' . implode(', ', $changes) . ')' : '';
    createNotification(
        'beneficiary',
        'update',
        'Beneficiary Updated',
        "Beneficiary '$beneficiary_name' has been updated$changes_text",
        'beneficiary',
        $beneficiary_id,
        $beneficiary_name,
        'medium'
    );
}

/**
 * Log beneficiary creation
 */
function logBeneficiaryCreate($beneficiary_id, $beneficiary_name) {
    createNotification(
        'beneficiary',
        'create',
        'New Beneficiary Added',
        "New beneficiary '$beneficiary_name' has been added to the system",
        'beneficiary',
        $beneficiary_id,
        $beneficiary_name,
        'medium'
    );
}

/**
 * Log transaction deletion
 */
function logTransactionDelete($transaction_id, $transaction_type, $item_name, $quantity, $unit) {
    createNotification(
        'transaction',
        'delete',
        'Transaction Deleted',
        "$transaction_type transaction for $item_name (Quantity: $quantity $unit) has been deleted",
        'transaction',
        $transaction_id,
        $item_name,
        'high'
    );
}

/**
 * Log transaction update
 */
function logTransactionUpdate($transaction_id, $transaction_type, $item_name) {
    createNotification(
        'transaction',
        'update',
        'Transaction Updated',
        "$transaction_type transaction for $item_name has been updated",
        'transaction',
        $transaction_id,
        $item_name,
        'medium'
    );
}

/**
 * Log transaction creation
 */
function logTransactionCreate($transaction_type, $item_name, $quantity, $unit, $beneficiary_name = null) {
    $beneficiary_text = $beneficiary_name ? " to $beneficiary_name" : '';
    $action = $transaction_type;
    
    createNotification(
        'transaction',
        $action,
        ucfirst(str_replace('_', ' ', $transaction_type)) . ' Transaction',
        "$transaction_type for $item_name (Quantity: $quantity $unit)$beneficiary_text",
        'transaction',
        null,
        $item_name,
        'medium'
    );
}

/**
 * Get all notifications
 * @param int $limit Optional limit
 * @param int $offset Optional offset
 * @param string $filter Optional filter (all, unread, today)
 * @return array
 */
function getAllNotifications($limit = null, $offset = 0, $filter = 'all') {
    $conn = getDBConnection();
    
    $query = "SELECT n.*, u.full_name as created_by_name 
              FROM notifications n
              LEFT JOIN users u ON n.created_by = u.id";
    
    $conditions = [];
    
    if ($filter === 'unread') {
        $conditions[] = "n.is_read = 0";
    } elseif ($filter === 'today') {
        $conditions[] = "DATE(n.created_at) = CURDATE()";
    }
    
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $query .= " ORDER BY n.created_at DESC";
    
    if ($limit) {
        $query .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    }
    
    $result = $conn->query($query);
    $notifications = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
    }
    
    return $notifications;
}

/**
 * Get notification statistics
 * @return array
 */
function getNotificationStats() {
    $conn = getDBConnection();
    
    $stats = [
        'total' => 0,
        'unread' => 0,
        'today' => 0
    ];
    
    $total_query = "SELECT COUNT(*) as count FROM notifications";
    $result = $conn->query($total_query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total'] = (int)$row['count'];
    }
    
    $unread_query = "SELECT COUNT(*) as count FROM notifications WHERE is_read = 0";
    $result = $conn->query($unread_query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['unread'] = (int)$row['count'];
    }
    
    $today_query = "SELECT COUNT(*) as count FROM notifications WHERE DATE(created_at) = CURDATE()";
    $result = $conn->query($today_query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['today'] = (int)$row['count'];
    }
    
    return $stats;
}

/**
 * Mark notification as read
 * @param int $notification_id
 * @return bool
 */
function markNotificationRead($notification_id) {
    $conn = getDBConnection();
    $notification_id = (int)$notification_id;
    
    $query = "UPDATE notifications SET is_read = 1 WHERE id = $notification_id";
    return $conn->query($query);
}

/**
 * Mark all notifications as read
 * @return bool
 */
function markAllNotificationsRead() {
    $conn = getDBConnection();
    $query = "UPDATE notifications SET is_read = 1 WHERE is_read = 0";
    return $conn->query($query);
}

/**
 * Delete notification
 * @param int $notification_id
 * @return bool
 */
function deleteNotification($notification_id) {
    $conn = getDBConnection();
    $notification_id = (int)$notification_id;
    
    $query = "DELETE FROM notifications WHERE id = $notification_id";
    return $conn->query($query);
}

/**
 * Delete multiple notifications
 * @param array $notification_ids
 * @return bool
 */
function deleteNotifications($notification_ids) {
    if (empty($notification_ids)) {
        return false;
    }
    
    $conn = getDBConnection();
    $ids = array_map('intval', $notification_ids);
    $ids_string = implode(',', $ids);
    
    $query = "DELETE FROM notifications WHERE id IN ($ids_string)";
    return $conn->query($query);
}









