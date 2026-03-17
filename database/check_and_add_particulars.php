<?php
/**
 * Check and Add Particulars Column Script
 * This script checks if the particulars column exists in reusable_transactions
 * and adds it if it doesn't exist.
 */

require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

// Check if column exists
$check_query = "SHOW COLUMNS FROM reusable_transactions LIKE 'particulars'";
$result = $conn->query($check_query);

if ($result && $result->num_rows > 0) {
    echo "✅ The 'particulars' column already exists in reusable_transactions table.\n";
} else {
    echo "❌ The 'particulars' column does NOT exist. Adding it now...\n";
    
    // Add the column
    $alter_query = "ALTER TABLE reusable_transactions 
                    ADD COLUMN particulars VARCHAR(255) AFTER beneficiary_name";
    
    if ($conn->query($alter_query)) {
        echo "✅ Successfully added 'particulars' column to reusable_transactions table!\n";
    } else {
        echo "❌ Error adding column: " . $conn->error . "\n";
    }
}

// Verify the column exists now
$verify_query = "SHOW COLUMNS FROM reusable_transactions LIKE 'particulars'";
$verify_result = $conn->query($verify_query);

if ($verify_result && $verify_result->num_rows > 0) {
    echo "\n✅ Verification: The 'particulars' column is now present in the table.\n";
    echo "You can now refresh your item details page to see the particulars field working.\n";
} else {
    echo "\n❌ Verification failed: Column still not found. Please check database permissions.\n";
}

$conn->close();






