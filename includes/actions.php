<?php
/**
 * API Actions Handler
 * Handles AJAX requests for CRUD operations
 */

header('Content-Type: application/json');

require_once __DIR__ . '/consumable_crud.php';
require_once __DIR__ . '/reusable_crud.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    // Consumable Item Actions
    case 'add_consumable':
        $result = addConsumableTransaction($_POST);
        echo json_encode($result);
        break;
        
    case 'update_consumable':
        $transaction_id = (int)$_POST['transaction_id'];
        unset($_POST['action'], $_POST['transaction_id']);
        $result = updateConsumableTransaction($transaction_id, $_POST);
        echo json_encode($result);
        break;
        
    case 'delete_consumable':
        $transaction_id = (int)$_POST['transaction_id'];
        $result = deleteConsumableTransaction($transaction_id);
        echo json_encode($result);
        break;
        
    case 'get_consumable_transactions':
        $item_id = (int)$_GET['item_id'];
        $date_from = $_GET['date_from'] ?? null;
        $date_to = $_GET['date_to'] ?? null;
        $transactions = getConsumableTransactions($item_id, $date_from, $date_to);
        echo json_encode(['success' => true, 'data' => $transactions]);
        break;
    
    // Reusable Item Actions
    case 'add_reusable':
        $result = addReusableTransaction($_POST);
        echo json_encode($result);
        break;
        
    case 'update_reusable':
        $transaction_id = (int)$_POST['transaction_id'];
        unset($_POST['action'], $_POST['transaction_id']);
        $result = updateReusableTransaction($transaction_id, $_POST);
        echo json_encode($result);
        break;
        
    case 'delete_reusable':
        $transaction_id = (int)$_POST['transaction_id'];
        $result = deleteReusableTransaction($transaction_id);
        echo json_encode($result);
        break;
        
    case 'get_reusable_transactions':
        $item_id = (int)$_GET['item_id'];
        $date_from = $_GET['date_from'] ?? null;
        $date_to = $_GET['date_to'] ?? null;
        $transactions = getReusableTransactions($item_id, $date_from, $date_to);
        echo json_encode(['success' => true, 'data' => $transactions]);
        break;
        
    case 'get_borrowed_items':
        $item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : null;
        $borrowed = getBorrowedItems($item_id);
        echo json_encode(['success' => true, 'data' => $borrowed]);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}











