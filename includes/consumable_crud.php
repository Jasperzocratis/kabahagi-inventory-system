<?php
/**
 * CRUD Operations for Consumable Items
 * Drinking Water, Coffin
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/migrate.php';

// Ensure database is migrated
migrateConsumableTransactions();

/**
 * Add consumable transaction (receipt, release, or beginning balance)
 * @param array $data Transaction data
 * @return array Result with success status and message
 */
function addConsumableTransaction($data) {
    $conn = getDBConnection();
    
    $item_id = (int)$data['item_id'];
    $transaction_type = escapeString($data['transaction_type']); // receipt, release, beginning_balance
    $quantity = (float)$data['quantity'];
    $purchase_request_no = isset($data['purchase_request_no']) ? escapeString($data['purchase_request_no']) : '';
    $particulars = isset($data['particulars']) ? escapeString($data['particulars']) : '';
    $beneficiary_name = isset($data['beneficiary_name']) ? escapeString($data['beneficiary_name']) : '';
    $purpose = isset($data['purpose']) ? escapeString($data['purpose']) : '';
    $received_by = isset($data['received_by']) ? (int)$data['received_by'] : null;
    $released_by = isset($data['released_by']) ? (int)$data['released_by'] : null;
    $verified_by = isset($data['verified_by']) ? (int)$data['verified_by'] : null;
    $release_recipient = isset($data['release_recipient']) ? escapeString($data['release_recipient']) : '';
    $received_by_staff_name = isset($data['received_by_staff_name']) ? escapeString($data['received_by_staff_name']) : '';
    $released_by_staff_id = isset($data['released_by_staff_id']) ? (int)$data['released_by_staff_id'] : null;
    $verified_by_supervisor_id = isset($data['verified_by_supervisor_id']) ? (int)$data['verified_by_supervisor_id'] : null;
    $remarks = isset($data['remarks']) ? escapeString($data['remarks']) : '';
    
    // Get current balance
    $current_balance = getConsumableBalance($item_id);
    
    // Calculate new balance
    if ($transaction_type === 'receipt' || $transaction_type === 'beginning_balance') {
        $new_balance = $current_balance + $quantity;
    } elseif ($transaction_type === 'release') {
        // Check if sufficient stock
        if ($current_balance < $quantity) {
            return [
                'success' => false,
                'message' => 'Insufficient stock. Available: ' . $current_balance
            ];
        }
        $new_balance = $current_balance - $quantity;
    } else {
        return ['success' => false, 'message' => 'Invalid transaction type'];
    }
    
    // Get or create beneficiary
    $beneficiary_id = null;
    if (!empty($beneficiary_name)) {
        $beneficiary_id = addOrGetBeneficiary($beneficiary_name);
    }
    
    // Insert transaction
    $query = "INSERT INTO consumable_transactions 
              (item_id, transaction_type, purchase_request_no, beneficiary_id, beneficiary_name, 
               particulars, purpose, quantity, balance_after, received_by, released_by, verified_by, 
               release_recipient, received_by_staff_name, released_by_staff_id, verified_by_supervisor_id, remarks) 
              VALUES 
              ($item_id, '$transaction_type', '$purchase_request_no', " . 
              ($beneficiary_id ? $beneficiary_id : 'NULL') . ", 
              '$beneficiary_name', '$particulars', '$purpose', $quantity, $new_balance, " .
              ($received_by ? $received_by : 'NULL') . ", " .
              ($released_by ? $released_by : 'NULL') . ", " .
              ($verified_by ? $verified_by : 'NULL') . ", " .
              ($release_recipient ? "'$release_recipient'" : 'NULL') . ", " .
              ($received_by_staff_name ? "'$received_by_staff_name'" : 'NULL') . ", " .
              ($released_by_staff_id ? $released_by_staff_id : 'NULL') . ", " .
              ($verified_by_supervisor_id ? $verified_by_supervisor_id : 'NULL') . ", '$remarks')";
    
    if ($conn->query($query)) {
        // Get item info for notification
        $item_query = "SELECT item_name, unit FROM items WHERE id = $item_id";
        $item_result = $conn->query($item_query);
        $item_data = $item_result->fetch_assoc();
        
        // Log notification
        if ($item_data) {
            logTransactionCreate(
                $transaction_type,
                $item_data['item_name'],
                $quantity,
                $item_data['unit'],
                $beneficiary_name
            );
        }
        
        return [
            'success' => true,
            'message' => 'Transaction added successfully',
            'transaction_id' => $conn->insert_id,
            'new_balance' => $new_balance
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Error: ' . $conn->error
        ];
    }
}

/**
 * Update consumable transaction
 * @param int $transaction_id
 * @param array $data Updated data
 * @return array Result
 */
function updateConsumableTransaction($transaction_id, $data) {
    $conn = getDBConnection();
    $transaction_id = (int)$transaction_id;
    
    // Get original transaction
    $query = "SELECT * FROM consumable_transactions WHERE id = $transaction_id";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'message' => 'Transaction not found'];
    }
    
    $original = $result->fetch_assoc();
    
    // Update fields
    $updates = [];
    if (isset($data['purchase_request_no'])) {
        $updates[] = "purchase_request_no = '" . escapeString($data['purchase_request_no']) . "'";
    }
    if (isset($data['beneficiary_name'])) {
        $beneficiary_name = escapeString($data['beneficiary_name']);
        $updates[] = "beneficiary_name = '$beneficiary_name'";
        if (!empty($beneficiary_name)) {
            $beneficiary_id = addOrGetBeneficiary($beneficiary_name);
            $updates[] = "beneficiary_id = " . ($beneficiary_id ? $beneficiary_id : 'NULL');
        }
    }
    if (isset($data['purpose'])) {
        $updates[] = "purpose = '" . escapeString($data['purpose']) . "'";
    }
    if (isset($data['quantity'])) {
        $updates[] = "quantity = " . (float)$data['quantity'];
    }
    if (isset($data['remarks'])) {
        $updates[] = "remarks = '" . escapeString($data['remarks']) . "'";
    }
    if (isset($data['received_by'])) {
        $updates[] = "received_by = " . ($data['received_by'] ? (int)$data['received_by'] : 'NULL');
    }
    if (isset($data['released_by'])) {
        $updates[] = "released_by = " . ($data['released_by'] ? (int)$data['released_by'] : 'NULL');
    }
    if (isset($data['verified_by'])) {
        $updates[] = "verified_by = " . ($data['verified_by'] ? (int)$data['verified_by'] : 'NULL');
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'No fields to update'];
    }
    
    $query = "UPDATE consumable_transactions SET " . implode(', ', $updates) . 
             " WHERE id = $transaction_id";
    
    if ($conn->query($query)) {
        // Recalculate balances for all transactions after this one
        recalculateConsumableBalances($original['item_id'], $transaction_id);
        
        return ['success' => true, 'message' => 'Transaction updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Error: ' . $conn->error];
    }
}

/**
 * Delete consumable transaction
 * @param int $transaction_id
 * @return array Result
 */
function deleteConsumableTransaction($transaction_id) {
    $conn = getDBConnection();
    $transaction_id = (int)$transaction_id;
    
    // Get transaction info before deleting
    $query = "SELECT item_id FROM consumable_transactions WHERE id = $transaction_id";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'message' => 'Transaction not found'];
    }
    
    $row = $result->fetch_assoc();
    $item_id = $row['item_id'];
    
    // Get transaction details before deleting
    $get_query = "SELECT ct.*, i.item_name, i.unit FROM consumable_transactions ct 
                  LEFT JOIN items i ON ct.item_id = i.id 
                  WHERE ct.id = $transaction_id";
    $get_result = $conn->query($get_query);
    $transaction_data = null;
    if ($get_result && $get_result->num_rows > 0) {
        $transaction_data = $get_result->fetch_assoc();
    }
    
    // Delete transaction
    $query = "DELETE FROM consumable_transactions WHERE id = $transaction_id";
    
    if ($conn->query($query)) {
        // Log notification
        if ($transaction_data) {
            logTransactionDelete(
                $transaction_id,
                $transaction_data['transaction_type'],
                $transaction_data['item_name'],
                $transaction_data['quantity'],
                $transaction_data['unit']
            );
        }
        
        // Recalculate balances
        recalculateConsumableBalances($item_id);
        
        return ['success' => true, 'message' => 'Transaction deleted successfully'];
    } else {
        return ['success' => false, 'message' => 'Error: ' . $conn->error];
    }
}

/**
 * Recalculate balances for consumable item after a transaction change
 * @param int $item_id
 * @param int $from_transaction_id Optional: start from specific transaction
 */
function recalculateConsumableBalances($item_id, $from_transaction_id = null) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    // Get all transactions in order
    $query = "SELECT * FROM consumable_transactions 
              WHERE item_id = $item_id";
    
    if ($from_transaction_id) {
        $query .= " AND id >= " . (int)$from_transaction_id;
    }
    
    $query .= " ORDER BY transaction_date ASC, id ASC";
    
    $result = $conn->query($query);
    
    if (!$result) return;
    
    $balance = 0;
    
    while ($row = $result->fetch_assoc()) {
        if ($row['transaction_type'] === 'receipt' || $row['transaction_type'] === 'beginning_balance') {
            $balance += (float)$row['quantity'];
        } elseif ($row['transaction_type'] === 'release') {
            $balance -= (float)$row['quantity'];
        }
        
        // Update balance
        $update_query = "UPDATE consumable_transactions 
                        SET balance_after = $balance 
                        WHERE id = " . $row['id'];
        $conn->query($update_query);
    }
}

/**
 * Get consumable transactions for an item
 * @param int $item_id
 * @param string $date_from Optional
 * @param string $date_to Optional
 * @return array
 */
function getConsumableTransactions($item_id, $date_from = null, $date_to = null) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    $query = "SELECT ct.*, i.item_name, i.unit,
              u1.full_name as received_by_name,
              u2.full_name as released_by_name,
              u3.full_name as verified_by_name,
              ct.received_by_staff_name,
              s.office_name as staff_office_name,
              s.full_name as staff_full_name,
              sup.full_name as supervisor_full_name
              FROM consumable_transactions ct
              LEFT JOIN items i ON ct.item_id = i.id
              LEFT JOIN users u1 ON ct.received_by = u1.id
              LEFT JOIN users u2 ON ct.released_by = u2.id
              LEFT JOIN users u3 ON ct.verified_by = u3.id
              LEFT JOIN staff s ON ct.released_by_staff_id = s.id
              LEFT JOIN supervisors sup ON ct.verified_by_supervisor_id = sup.id
              WHERE ct.item_id = $item_id";
    
    if ($date_from) {
        $date_from = escapeString($date_from);
        $query .= " AND DATE(ct.transaction_date) >= '$date_from'";
    }
    
    if ($date_to) {
        $date_to = escapeString($date_to);
        $query .= " AND DATE(ct.transaction_date) <= '$date_to'";
    }
    
    $query .= " ORDER BY ct.transaction_date DESC, ct.id DESC";
    
    $result = $conn->query($query);
    $transactions = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
    }
    
    return $transactions;
}



