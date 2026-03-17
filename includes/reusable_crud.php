<?php
/**
 * CRUD Operations for Reusable Items
 * Tent, Chairs, Tables, Water Heater, Oxygen
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/notifications.php';

/**
 * Add reusable transaction (borrow, return, or beginning inventory)
 * @param array $data Transaction data
 * @return array Result with success status and message
 */
function addReusableTransaction($data) {
    $conn = getDBConnection();
    
    $item_id = (int)$data['item_id'];
    $transaction_type = escapeString($data['transaction_type']); // borrow, return, beginning_inventory
    $quantity = (int)$data['quantity'];
    $particulars = isset($data['particulars']) ? escapeString($data['particulars']) : '';
    $beneficiary_name = isset($data['beneficiary_name']) ? escapeString($data['beneficiary_name']) : '';
    $purpose = isset($data['purpose']) ? escapeString($data['purpose']) : '';
    $status = isset($data['status']) ? escapeString($data['status']) : 'available';
    $condition_notes = isset($data['condition_notes']) ? escapeString($data['condition_notes']) : '';
    
    // Handle received_by_staff_name as text input (person requesting from outside)
    $received_by_staff_name = isset($data['received_by_staff_name']) ? escapeString($data['received_by_staff_name']) : '';
    // Handle released_by_staff_id as INT (office staff who releases - select dropdown)
    $released_by_staff_id = isset($data['released_by_staff_id']) ? (int)$data['released_by_staff_id'] : null;
    
    // Still support received_by and released_by for backward compatibility (user IDs)
    $received_by = null;
    if (isset($data['received_by']) && !empty($data['received_by'])) {
        $received_by = (int)$data['received_by'];
    }
    
    $released_by = null;
    if (isset($data['released_by']) && !empty($data['released_by'])) {
        $released_by = (int)$data['released_by'];
    }
    
    $verified_by = null;
    if (isset($data['verified_by_supervisor_id']) && !empty($data['verified_by_supervisor_id'])) {
        // Convert supervisor ID to user ID by finding user with role 'supervisor' and matching name
        $supervisor_id = (int)$data['verified_by_supervisor_id'];
        $supervisor_query = "SELECT full_name FROM supervisors WHERE id = $supervisor_id LIMIT 1";
        $supervisor_result = $conn->query($supervisor_query);
        if ($supervisor_result && $supervisor_result->num_rows > 0) {
            $supervisor_name = $supervisor_result->fetch_assoc()['full_name'];
            $user_query = "SELECT id FROM users WHERE full_name = " . $conn->real_escape_string($supervisor_name) . " AND role = 'supervisor' AND is_active = 1 LIMIT 1";
            $user_result = $conn->query($user_query);
            if ($user_result && $user_result->num_rows > 0) {
                $verified_by = (int)$user_result->fetch_assoc()['id'];
            }
        }
    } elseif (isset($data['verified_by']) && !empty($data['verified_by'])) {
        $verified_by = (int)$data['verified_by'];
    }
    
    // Fallback: If verified_by is still null, use current user ID
    // This ensures we always have a valid user ID for verified_by to avoid foreign key constraint errors
    if ($verified_by === null) {
        if (isset($data['current_user_id']) && !empty($data['current_user_id'])) {
            $verified_by = (int)$data['current_user_id'];
        } else {
            // Last resort: get any active user (preferably admin or supervisor)
            $fallback_query = "SELECT id FROM users WHERE is_active = 1 ORDER BY role DESC LIMIT 1";
            $fallback_result = $conn->query($fallback_query);
            if ($fallback_result && $fallback_result->num_rows > 0) {
                $verified_by = (int)$fallback_result->fetch_assoc()['id'];
            }
        }
    }
    
    $remarks = isset($data['remarks']) ? escapeString($data['remarks']) : '';
    
    // Get current balance
    $current_balance = getReusableBalance($item_id);
    
    // Calculate new balance
    if ($transaction_type === 'beginning_inventory') {
        $new_balance = $quantity;
    } elseif ($transaction_type === 'borrow') {
        // Check if sufficient stock
        if ($current_balance < $quantity) {
            return [
                'success' => false,
                'message' => 'Insufficient stock. Available: ' . $current_balance
            ];
        }
        $new_balance = $current_balance - $quantity;
        $status = 'in_use';
    } elseif ($transaction_type === 'return') {
        $new_balance = $current_balance + $quantity;
        $status = 'returned';
    } else {
        return ['success' => false, 'message' => 'Invalid transaction type'];
    }
    
    // Get or create beneficiary
    $beneficiary_id = null;
    if (!empty($beneficiary_name)) {
        $beneficiary_id = addOrGetBeneficiary($beneficiary_name);
    }
    
    // Set dates
    $borrow_date = ($transaction_type === 'borrow') ? 'NOW()' : 'NULL';
    $return_date = ($transaction_type === 'return') ? 'NOW()' : 'NULL';
    
    // Get borrow_transaction_id if this is a return transaction
    $borrow_transaction_id = null;
    if ($transaction_type === 'return' && isset($data['borrow_transaction_id']) && !empty($data['borrow_transaction_id'])) {
        $borrow_transaction_id = (int)$data['borrow_transaction_id'];
    }
    
    // Check if borrow_transaction_id column exists in the table
    $column_exists = false;
    $check_column = "SHOW COLUMNS FROM reusable_transactions LIKE 'borrow_transaction_id'";
    $column_result = $conn->query($check_column);
    if ($column_result && $column_result->num_rows > 0) {
        $column_exists = true;
    }
    
    // Check if received_by_staff_name and released_by_staff_id columns exist
    $received_staff_name_exists = false;
    $released_staff_id_exists = false;
    $check_received = "SHOW COLUMNS FROM reusable_transactions LIKE 'received_by_staff_name'";
    $check_released = "SHOW COLUMNS FROM reusable_transactions LIKE 'released_by_staff_id'";
    $received_result = $conn->query($check_received);
    $released_result = $conn->query($check_released);
    if ($received_result && $received_result->num_rows > 0) {
        $received_staff_name_exists = true;
    }
    if ($released_result && $released_result->num_rows > 0) {
        $released_staff_id_exists = true;
    }
    
    // Check if particulars column exists
    $particulars_exists = false;
    $check_particulars = "SHOW COLUMNS FROM reusable_transactions LIKE 'particulars'";
    $particulars_result = $conn->query($check_particulars);
    if ($particulars_result && $particulars_result->num_rows > 0) {
        $particulars_exists = true;
    }
    
    // Build INSERT query - always try to include staff columns if they exist
    $columns = "item_id, transaction_type, beneficiary_id, beneficiary_name, purpose, quantity, balance_after, borrow_date, return_date, status, condition_notes, received_by, released_by, verified_by";
    $values = "$item_id, '$transaction_type', " . 
              ($beneficiary_id ? $beneficiary_id : 'NULL') . ", 
              '$beneficiary_name', '$purpose', $quantity, $new_balance, " .
              ($borrow_date === 'NULL' ? 'NULL' : $borrow_date) . ", " .
              ($return_date === 'NULL' ? 'NULL' : $return_date) . ", 
              '$status', '$condition_notes', " .
              ($received_by ? $received_by : 'NULL') . ", " .
              ($released_by ? $released_by : 'NULL') . ", " .
              ($verified_by ? $verified_by : 'NULL');
    
    // Add particulars column if it exists
    if ($particulars_exists) {
        $columns .= ", particulars";
        $values .= ", " . ($particulars ? "'$particulars'" : 'NULL');
    }
    
    // Add staff columns if they exist
    if ($received_staff_name_exists) {
        $columns .= ", received_by_staff_name";
        $values .= ", " . ($received_by_staff_name ? "'$received_by_staff_name'" : 'NULL');
    }
    if ($released_staff_id_exists) {
        $columns .= ", released_by_staff_id";
        $values .= ", " . ($released_by_staff_id ? $released_by_staff_id : 'NULL');
    }
    if ($column_exists) {
        $columns .= ", borrow_transaction_id";
        $values .= ", " . ($borrow_transaction_id ? $borrow_transaction_id : 'NULL');
    }
    
    $columns .= ", remarks";
    $values .= ", '$remarks'";
    
    $query = "INSERT INTO reusable_transactions ($columns) VALUES ($values)";
    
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
 * Update reusable transaction
 * @param int $transaction_id
 * @param array $data Updated data
 * @return array Result
 */
function updateReusableTransaction($transaction_id, $data) {
    $conn = getDBConnection();
    $transaction_id = (int)$transaction_id;
    
    // Get original transaction
    $query = "SELECT * FROM reusable_transactions WHERE id = $transaction_id";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'message' => 'Transaction not found'];
    }
    
    $original = $result->fetch_assoc();
    
    // Update fields
    $updates = [];
    if (isset($data['beneficiary_name'])) {
        $beneficiary_name = escapeString($data['beneficiary_name']);
        $updates[] = "beneficiary_name = '$beneficiary_name'";
        if (!empty($beneficiary_name)) {
            $beneficiary_id = addOrGetBeneficiary($beneficiary_name);
            $updates[] = "beneficiary_id = " . ($beneficiary_id ? $beneficiary_id : 'NULL');
        }
    }
    if (isset($data['particulars'])) {
        $updates[] = "particulars = '" . escapeString($data['particulars']) . "'";
    }
    if (isset($data['purpose'])) {
        $updates[] = "purpose = '" . escapeString($data['purpose']) . "'";
    }
    if (isset($data['quantity'])) {
        $updates[] = "quantity = " . (int)$data['quantity'];
    }
    if (isset($data['status'])) {
        $updates[] = "status = '" . escapeString($data['status']) . "'";
    }
    if (isset($data['condition_notes'])) {
        $updates[] = "condition_notes = '" . escapeString($data['condition_notes']) . "'";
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
    
    $query = "UPDATE reusable_transactions SET " . implode(', ', $updates) . 
             " WHERE id = $transaction_id";
    
    if ($conn->query($query)) {
        // Recalculate balances for all transactions after this one
        recalculateReusableBalances($original['item_id'], $transaction_id);
        
        return ['success' => true, 'message' => 'Transaction updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Error: ' . $conn->error];
    }
}

/**
 * Delete reusable transaction
 * @param int $transaction_id
 * @return array Result
 */
function deleteReusableTransaction($transaction_id) {
    $conn = getDBConnection();
    $transaction_id = (int)$transaction_id;
    
    // Get transaction info before deleting
    $query = "SELECT item_id FROM reusable_transactions WHERE id = $transaction_id";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        return ['success' => false, 'message' => 'Transaction not found'];
    }
    
    $row = $result->fetch_assoc();
    $item_id = $row['item_id'];
    
    // Get transaction details before deleting
    $get_query = "SELECT rt.*, i.item_name, i.unit FROM reusable_transactions rt 
                  LEFT JOIN items i ON rt.item_id = i.id 
                  WHERE rt.id = $transaction_id";
    $get_result = $conn->query($get_query);
    $transaction_data = null;
    if ($get_result && $get_result->num_rows > 0) {
        $transaction_data = $get_result->fetch_assoc();
    }
    
    // Delete transaction
    $query = "DELETE FROM reusable_transactions WHERE id = $transaction_id";
    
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
        recalculateReusableBalances($item_id);
        
        return ['success' => true, 'message' => 'Transaction deleted successfully'];
    } else {
        return ['success' => false, 'message' => 'Error: ' . $conn->error];
    }
}

/**
 * Recalculate balances for reusable item after a transaction change
 * @param int $item_id
 * @param int $from_transaction_id Optional: start from specific transaction
 */
function recalculateReusableBalances($item_id, $from_transaction_id = null) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    // Get all transactions in order
    $query = "SELECT * FROM reusable_transactions 
              WHERE item_id = $item_id";
    
    if ($from_transaction_id) {
        $query .= " AND id >= " . (int)$from_transaction_id;
    }
    
    $query .= " ORDER BY transaction_date ASC, id ASC";
    
    $result = $conn->query($query);
    
    if (!$result) return;
    
    $balance = 0;
    
    while ($row = $result->fetch_assoc()) {
        if ($row['transaction_type'] === 'beginning_inventory') {
            $balance = (int)$row['quantity'];
        } elseif ($row['transaction_type'] === 'borrow') {
            $balance -= (int)$row['quantity'];
        } elseif ($row['transaction_type'] === 'return') {
            $balance += (int)$row['quantity'];
        }
        
        // Update balance
        $update_query = "UPDATE reusable_transactions 
                        SET balance_after = $balance 
                        WHERE id = " . $row['id'];
        $conn->query($update_query);
    }
}

/**
 * Get reusable transactions for an item
 * @param int $item_id
 * @param string $date_from Optional
 * @param string $date_to Optional
 * @return array
 */
function getReusableTransactions($item_id, $date_from = null, $date_to = null) {
    $conn = getDBConnection();
    $item_id = (int)$item_id;
    
    $query = "SELECT rt.*, i.item_name, i.unit,
              u1.full_name as received_by_name,
              u2.full_name as released_by_name,
              u3.full_name as verified_by_name,
              rt.received_by_staff_name,
              s.office_name as staff_office_name,
              s.full_name as staff_full_name
              FROM reusable_transactions rt
              LEFT JOIN items i ON rt.item_id = i.id
              LEFT JOIN users u1 ON rt.received_by = u1.id
              LEFT JOIN users u2 ON rt.released_by = u2.id
              LEFT JOIN users u3 ON rt.verified_by = u3.id
              LEFT JOIN staff s ON rt.released_by_staff_id = s.id
              WHERE rt.item_id = $item_id";
    
    if ($date_from) {
        $date_from = escapeString($date_from);
        $query .= " AND DATE(rt.transaction_date) >= '$date_from'";
    }
    
    if ($date_to) {
        $date_to = escapeString($date_to);
        $query .= " AND DATE(rt.transaction_date) <= '$date_to'";
    }
    
    $query .= " ORDER BY rt.transaction_date DESC, rt.id DESC";
    
    $result = $conn->query($query);
    $transactions = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
    }
    
    return $transactions;
}

/**
 * Get items currently borrowed (in use)
 * @param int $item_id Optional: filter by item
 * @return array
 */
function getBorrowedItems($item_id = null) {
    $conn = getDBConnection();
    
    $query = "SELECT rt.*, i.item_name, i.unit
              FROM reusable_transactions rt
              LEFT JOIN items i ON rt.item_id = i.id
              WHERE rt.status = 'in_use' AND rt.transaction_type = 'borrow'";
    
    if ($item_id) {
        $query .= " AND rt.item_id = " . (int)$item_id;
    }
    
    $query .= " ORDER BY rt.borrow_date DESC";
    
    $result = $conn->query($query);
    $borrowed = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $borrowed[] = $row;
        }
    }
    
    return $borrowed;
}



