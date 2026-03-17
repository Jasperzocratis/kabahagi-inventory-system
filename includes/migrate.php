<?php
/**
 * Database Migration Helper
 * Automatically adds missing columns to existing tables
 */

require_once __DIR__ . '/db.php';

/**
 * Check and add missing columns to consumable_transactions table
 */
function migrateConsumableTransactions() {
    $conn = getDBConnection();
    
    // Check if particulars column exists
    $check_query = "SHOW COLUMNS FROM consumable_transactions LIKE 'particulars'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        // Add particulars column
        $conn->query("ALTER TABLE consumable_transactions ADD COLUMN particulars VARCHAR(255) AFTER beneficiary_name");
    }
    
    // Check if release_recipient column exists
    $check_query = "SHOW COLUMNS FROM consumable_transactions LIKE 'release_recipient'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        // Add release_recipient column
        $conn->query("ALTER TABLE consumable_transactions ADD COLUMN release_recipient VARCHAR(255) AFTER verified_by");
    }
    
    // Check if release_recipient column exists
    $check_query = "SHOW COLUMNS FROM consumable_transactions LIKE 'release_recipient'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        // Add release_recipient column
        try {
            $conn->query("ALTER TABLE consumable_transactions ADD COLUMN release_recipient VARCHAR(255) AFTER verified_by");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
    }
    
    // Check if received_by_staff_name column exists (changed from received_by_staff_id to VARCHAR)
    $check_query = "SHOW COLUMNS FROM consumable_transactions LIKE 'received_by_staff_name'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        // Check if old received_by_staff_id column exists and migrate it
        $check_old = "SHOW COLUMNS FROM consumable_transactions LIKE 'received_by_staff_id'";
        $old_result = $conn->query($check_old);
        
        if ($old_result && $old_result->num_rows > 0) {
            // Migrate: Convert INT column to VARCHAR and rename
            try {
                // First, copy data from staff table if possible, then drop foreign key and column
                $conn->query("SET FOREIGN_KEY_CHECKS=0");
                $conn->query("ALTER TABLE consumable_transactions 
                              ADD COLUMN received_by_staff_name VARCHAR(255) AFTER release_recipient");
                // Copy data from staff table if staff_id exists
                $conn->query("UPDATE consumable_transactions ct
                              LEFT JOIN staff s ON ct.received_by_staff_id = s.id
                              SET ct.received_by_staff_name = CONCAT(s.office_name, ' - ', s.full_name)
                              WHERE ct.received_by_staff_id IS NOT NULL AND s.id IS NOT NULL");
                // Drop old column and foreign key
                $conn->query("ALTER TABLE consumable_transactions DROP COLUMN received_by_staff_id");
                $conn->query("SET FOREIGN_KEY_CHECKS=1");
            } catch (Exception $e) {
                // Migration might have issues, just add new column
                try {
                    $conn->query("ALTER TABLE consumable_transactions ADD COLUMN received_by_staff_name VARCHAR(255) AFTER release_recipient");
                } catch (Exception $e2) {
                    // Ignore
                }
            }
        } else {
            // Add new column directly
            try {
                $conn->query("ALTER TABLE consumable_transactions ADD COLUMN received_by_staff_name VARCHAR(255) AFTER release_recipient");
            } catch (Exception $e) {
                // Column might already exist, ignore
            }
        }
    }
    
    // Check if verified_by_supervisor_id column exists
    $check_query = "SHOW COLUMNS FROM consumable_transactions LIKE 'verified_by_supervisor_id'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        // Add verified_by_supervisor_id column
        try {
            $conn->query("ALTER TABLE consumable_transactions ADD COLUMN verified_by_supervisor_id INT AFTER received_by_staff_name");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
    }
    
    // Check and add released_by_staff_id column to consumable_transactions
    $check_released_consumable = "SHOW COLUMNS FROM consumable_transactions LIKE 'released_by_staff_id'";
    $result_released_consumable = $conn->query($check_released_consumable);
    
    if (!$result_released_consumable || $result_released_consumable->num_rows === 0) {
        try {
            $conn->query("SET FOREIGN_KEY_CHECKS=0");
            $conn->query("ALTER TABLE consumable_transactions ADD COLUMN released_by_staff_id INT AFTER received_by_staff_name");
            $conn->query("ALTER TABLE consumable_transactions ADD CONSTRAINT fk_consumable_released_by_staff FOREIGN KEY (released_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL");
            $conn->query("SET FOREIGN_KEY_CHECKS=1");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
    }
    
    // Check and add staff columns to reusable_transactions
    $check_received = "SHOW COLUMNS FROM reusable_transactions LIKE 'received_by_staff_name'";
    $result_received = $conn->query($check_received);
    
    if (!$result_received || $result_received->num_rows === 0) {
        try {
            $conn->query("ALTER TABLE reusable_transactions ADD COLUMN received_by_staff_name VARCHAR(255) AFTER verified_by");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
    }
    
    // Check if released_by_staff_name exists and migrate to released_by_staff_id
    $check_released_name = "SHOW COLUMNS FROM reusable_transactions LIKE 'released_by_staff_name'";
    $result_released_name = $conn->query($check_released_name);
    $check_released_id = "SHOW COLUMNS FROM reusable_transactions LIKE 'released_by_staff_id'";
    $result_released_id = $conn->query($check_released_id);
    
    if (($result_released_name && $result_released_name->num_rows > 0) && (!$result_released_id || $result_released_id->num_rows === 0)) {
        // Migrate: Convert released_by_staff_name VARCHAR to released_by_staff_id INT
        try {
            $conn->query("SET FOREIGN_KEY_CHECKS=0");
            $conn->query("ALTER TABLE reusable_transactions ADD COLUMN released_by_staff_id INT AFTER received_by_staff_name");
            // Note: We can't automatically convert text names to IDs, so we'll just add the new column
            // Old released_by_staff_name data will remain but won't be used
            $conn->query("ALTER TABLE reusable_transactions ADD CONSTRAINT fk_reusable_released_by_staff FOREIGN KEY (released_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL");
            $conn->query("SET FOREIGN_KEY_CHECKS=1");
        } catch (Exception $e) {
            // Migration might have issues, ignore
        }
    } elseif (!$result_released_id || $result_released_id->num_rows === 0) {
        // Add new column directly
        try {
            $conn->query("SET FOREIGN_KEY_CHECKS=0");
            $conn->query("ALTER TABLE reusable_transactions ADD COLUMN released_by_staff_id INT AFTER received_by_staff_name");
            $conn->query("ALTER TABLE reusable_transactions ADD CONSTRAINT fk_reusable_released_by_staff FOREIGN KEY (released_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL");
            $conn->query("SET FOREIGN_KEY_CHECKS=1");
        } catch (Exception $e) {
            // Column might already exist, ignore
        }
    }
}

/**
 * Check and create staff and supervisors tables if they don't exist
 */
function migrateStaffAndSupervisors() {
    $conn = getDBConnection();
    
    // Check if supervisors table exists
    $check_query = "SHOW TABLES LIKE 'supervisors'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS supervisors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(255) NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_full_name (full_name),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        // Insert default supervisor
        $conn->query("INSERT INTO supervisors (full_name) VALUES ('LEMUEL LUMAGOD') ON DUPLICATE KEY UPDATE full_name=full_name");
    }
    
    // Check if staff table exists
    $check_query = "SHOW TABLES LIKE 'staff'";
    $result = $conn->query($check_query);
    
    if (!$result || $result->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS staff (
            id INT AUTO_INCREMENT PRIMARY KEY,
            office_name VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_office_name (office_name),
            INDEX idx_full_name (full_name),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

/**
 * Run all migrations
 */
function runMigrations() {
    migrateStaffAndSupervisors();
    migrateConsumableTransactions();
}

