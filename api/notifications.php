<?php
/**
 * Notifications API Endpoint
 * Returns recent notifications for the current user
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$current_user = getCurrentUser();
$conn = getDBConnection();

/**
 * Helper function to get time ago
 */
function getTimeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}

// Get recent transactions as notifications
$notifications = [];

// Get recent consumable transactions
$consumable_query = "SELECT ct.*, i.item_name, i.unit,
                     CASE 
                         WHEN ct.transaction_type = 'receipt' THEN CONCAT('Received ', ct.quantity, ' ', i.unit, ' of ', i.item_name)
                         WHEN ct.transaction_type = 'release' THEN CONCAT('Released ', ct.quantity, ' ', i.unit, ' of ', i.item_name)
                         ELSE CONCAT('Transaction for ', i.item_name)
                     END as notification_title,
                     CASE 
                         WHEN ct.transaction_type = 'receipt' THEN CONCAT('Received by ', COALESCE(u1.full_name, 'Unknown'))
                         WHEN ct.transaction_type = 'release' THEN CONCAT('Released to ', COALESCE(ct.beneficiary_name, 'Unknown'))
                         ELSE 'Transaction processed'
                     END as notification_message
                     FROM consumable_transactions ct
                     LEFT JOIN items i ON ct.item_id = i.id
                     LEFT JOIN users u1 ON ct.received_by = u1.id
                     ORDER BY ct.transaction_date DESC
                     LIMIT 5";

$consumable_result = $conn->query($consumable_query);
if ($consumable_result) {
    while ($row = $consumable_result->fetch_assoc()) {
        $notifications[] = [
            'id' => 'c_' . $row['id'],
            'title' => $row['notification_title'],
            'message' => $row['notification_message'],
            'date' => $row['transaction_date'],
            'time_ago' => getTimeAgo($row['transaction_date']),
            'type' => 'consumable',
            'read' => false
        ];
    }
}

// Get recent reusable transactions
$reusable_query = "SELECT rt.*, i.item_name, i.unit,
                   CASE 
                       WHEN rt.transaction_type = 'borrow' THEN CONCAT('Borrowed ', rt.quantity, ' ', i.item_name)
                       WHEN rt.transaction_type = 'return' THEN CONCAT('Returned ', rt.quantity, ' ', i.item_name)
                       ELSE CONCAT('Transaction for ', i.item_name)
                   END as notification_title,
                   CASE 
                       WHEN rt.transaction_type = 'borrow' THEN CONCAT('Borrowed by ', COALESCE(rt.beneficiary_name, 'Unknown'))
                       WHEN rt.transaction_type = 'return' THEN CONCAT('Returned by ', COALESCE(rt.beneficiary_name, 'Unknown'))
                       ELSE 'Transaction processed'
                   END as notification_message
                   FROM reusable_transactions rt
                   LEFT JOIN items i ON rt.item_id = i.id
                   ORDER BY rt.transaction_date DESC
                   LIMIT 5";

$reusable_result = $conn->query($reusable_query);
if ($reusable_result) {
    while ($row = $reusable_result->fetch_assoc()) {
        $notifications[] = [
            'id' => 'r_' . $row['id'],
            'title' => $row['notification_title'],
            'message' => $row['notification_message'],
            'date' => $row['transaction_date'],
            'time_ago' => getTimeAgo($row['transaction_date']),
            'type' => 'reusable',
            'read' => false
        ];
    }
}

// Sort by date (most recent first)
usort($notifications, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Limit to 5 most recent
$notifications = array_slice($notifications, 0, 5);

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => count($notifications)
]);

