-- ============================================================================
-- Kabahagi System Database Schema
-- ============================================================================
-- 
-- OFFLINE FUNCTIONALITY & DATA PERSISTENCE
-- ============================================================================
-- This database is designed to work completely OFFLINE with XAMPP:
-- 
-- ✅ NO INTERNET REQUIRED
--    - XAMPP runs locally on your computer (Apache + MySQL + PHP)
--    - Forms can submit data without internet connection
--    - MySQL stores all records locally on your hard drive
--    - Offline data input is 100% supported
--
-- ✅ AUTOMATIC DATE/TIME STAMPING
--    - All tables use DEFAULT CURRENT_TIMESTAMP for automatic date/time
--    - MySQL uses your PC's system time automatically
--    - No PHP code needed - MySQL handles it automatically
--    - Works completely offline
--
-- ✅ DATA PERSISTENCE ACROSS RESTARTS
--    - Restarting MySQL/XAMPP will NOT delete your data
--    - Closing XAMPP will NOT delete your data
--    - Restarting your laptop will NOT delete your data
--    - Your data is SAFE as long as:
--      * You do not delete the database
--      * You do not reinstall XAMPP and remove the data folder
--      * MySQL shuts down normally (which it does by default)
--
-- ✅ DATA STORAGE LOCATION
--    - Data is stored in: C:\xampp\mysql\data\kabahagi_system\
--    - This folder persists even when XAMPP is closed
--    - Backup this folder to keep your data safe
--
-- ============================================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS kabahagi_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kabahagi_system;

-- Table: items
-- Stores all inventory items (consumable and reusable)
-- Automatic timestamps: created_at and updated_at are auto-managed by MySQL
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL UNIQUE,
    item_type ENUM('consumable', 'reusable') NOT NULL,
    unit VARCHAR(50) DEFAULT 'pcs',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Auto-filled when record is created (offline-safe)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- Auto-updated on any change (offline-safe)
    INDEX idx_item_type (item_type),
    INDEX idx_item_name (item_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Note: When an item is deleted from this table, related rows in
-- `consumable_transactions` and `reusable_transactions` are automatically
-- removed because of ON DELETE CASCADE on their foreign keys.

-- Table: beneficiaries
-- Stores beneficiary/recipient information
-- Automatic timestamps: created_at and updated_at are auto-managed by MySQL
CREATE TABLE IF NOT EXISTS beneficiaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact_info VARCHAR(255),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Auto-filled when record is created (offline-safe)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- Auto-updated on any change (offline-safe)
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: users
-- Stores user information (who received/released/verified items) and login credentials
-- Automatic timestamps: created_at and updated_at are auto-managed by MySQL
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'staff',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME, -- Set manually when user logs in
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Auto-filled when record is created (offline-safe)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- Auto-updated on any change (offline-safe)
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role values used in the system:
-- 'admin'      = Administrator (full access)
-- 'supervisor' = Supervisor / Supply Officer
-- 'staff'      = Standard staff user

-- Note: Additional user accounts created through the "Add Account" page
-- are also stored in this `users` table using the same structure above.

-- Table: consumable_transactions
-- For consumable items: Drinking Water, Coffin
-- Tracks receipt (incoming) and release (outgoing) transactions
-- 
-- AUTOMATIC TIMESTAMPING:
-- - transaction_date: Automatically set to current system date/time when record is created
-- - created_at: Automatically set when record is inserted
-- - updated_at: Automatically updated whenever record is modified
-- All timestamps work offline and use your PC's system time
CREATE TABLE IF NOT EXISTS consumable_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Auto-filled with system date/time
    transaction_type ENUM('receipt', 'release', 'beginning_balance') NOT NULL,
    purchase_request_no VARCHAR(100),
    beneficiary_id INT,
    beneficiary_name VARCHAR(255),
    particulars VARCHAR(255),
    purpose VARCHAR(255),
    quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    balance_after DECIMAL(10,2) NOT NULL DEFAULT 0,
    received_by INT,
    released_by INT,
    verified_by INT,
    release_recipient VARCHAR(255),
    received_by_staff_name VARCHAR(255), -- Text input for person requesting from outside
    released_by_staff_id INT, -- Select dropdown for office staff who releases
    verified_by_supervisor_id INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Auto-filled when record is created (offline-safe)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- Auto-updated on any change (offline-safe)
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE SET NULL,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by_supervisor_id) REFERENCES supervisors(id) ON DELETE SET NULL,
    INDEX idx_item_id (item_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_transaction_type (transaction_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: reusable_transactions
-- For reusable items: Tent, Chairs, Tables, Water Heater, Oxygen
-- Tracks borrow and return transactions
--
-- AUTOMATIC TIMESTAMPING:
-- - transaction_date: Automatically set to current system date/time when record is created
-- - created_at: Automatically set when record is inserted
-- - updated_at: Automatically updated whenever record is modified
-- All timestamps work offline and use your PC's system time
CREATE TABLE IF NOT EXISTS reusable_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Auto-filled with system date/time
    transaction_type ENUM('borrow', 'return', 'beginning_inventory') NOT NULL,
    beneficiary_id INT,
    beneficiary_name VARCHAR(255),
    particulars VARCHAR(255),
    purpose VARCHAR(255),
    quantity INT NOT NULL DEFAULT 1,
    balance_after INT NOT NULL DEFAULT 0,
    borrow_date DATETIME,
    return_date DATETIME,
    status ENUM('available', 'in_use', 'damaged', 'returned') DEFAULT 'available',
    condition_notes TEXT,
    received_by INT,
    released_by INT,
    verified_by INT,
    received_by_staff_name VARCHAR(255), -- Text input for person requesting from outside
    released_by_staff_id INT, -- Select dropdown for office staff who releases
    borrow_transaction_id INT, -- Links return transactions to their corresponding borrow transaction
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Auto-filled when record is created (offline-safe)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- Auto-updated on any change (offline-safe)
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE SET NULL,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (borrow_transaction_id) REFERENCES reusable_transactions(id) ON DELETE SET NULL,
    INDEX idx_item_id (item_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: restock_history
-- Stores restock transactions for both consumable and reusable items
CREATE TABLE IF NOT EXISTS restock_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    item_type ENUM('consumable', 'reusable') NOT NULL,
    transaction_id INT NOT NULL, -- References consumable_transactions.id or reusable_transactions.id
    quantity DECIMAL(10,2) NOT NULL,
    balance_before DECIMAL(10,2) NOT NULL DEFAULT 0,
    balance_after DECIMAL(10,2) NOT NULL DEFAULT 0,
    particulars VARCHAR(255),
    restocked_by INT,
    verified_by INT,
    remarks TEXT,
    restock_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (restocked_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_item_id (item_id),
    INDEX idx_item_type (item_type),
    INDEX idx_restock_date (restock_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: notifications
-- Stores system notifications for user actions
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('item', 'beneficiary', 'transaction', 'user', 'system') NOT NULL,
    action ENUM('create', 'update', 'delete', 'receipt', 'release', 'borrow', 'return') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    entity_name VARCHAR(255),
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read TINYINT(1) DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_type (type),
    INDEX idx_action (action),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    INDEX idx_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default items
INSERT INTO items (item_name, item_type, unit) VALUES
('Drinking Water', 'consumable', 'gallons'),
('Coffin', 'consumable', 'pcs'),
('Tent', 'reusable', 'pcs'),
('Chairs', 'reusable', 'pcs'),
('Tables', 'reusable', 'pcs'),
('Water Heater', 'reusable', 'pcs'),
('Oxygen', 'reusable', 'pcs')
ON DUPLICATE KEY UPDATE item_name=item_name;

-- Table: supervisors
-- Stores supervisor information
CREATE TABLE IF NOT EXISTS supervisors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_full_name (full_name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: staff
-- Stores office staff information
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    office_name VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_office_name (office_name),
    INDEX idx_full_name (full_name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default supervisor
INSERT INTO supervisors (full_name) VALUES
('LEMUEL LUMAGOD')
ON DUPLICATE KEY UPDATE full_name=full_name;

-- Insert default users with passwords
-- Default admin credentials: username: admin, password: admin123
-- Default supervisor credentials: username: supervisor, password: supervisor123
-- Default staff credentials: username: staff, password: staff123
-- Passwords are hashed using password_hash() with PASSWORD_DEFAULT
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$yx/O5GknrggE5U.b18qb3.kMg70OREznwjPLhcs32oFGeei64HELy', 'Administrator', 'admin'),
('supervisor', '$2y$10$8fRmhQ5xZ2Ri6mLX.GBOHOoGtyG1.LS9zURBr95aK1uAKEuQhsFwu', 'Supervisor', 'supervisor'),
('staff', '$2y$10$BNfwCEEHD6o3lYijohP4uuf65/UP/R3c9tidDqPuMtYf2Hl2ycF2.', 'Staff Member', 'staff')
ON DUPLICATE KEY UPDATE username=username;

-- Note: Default passwords are:
-- admin: admin123
-- supervisor: supervisor123
-- staff: staff123
-- Please change these passwords after first login for security!

-- ============================================================================
-- UPDATE SCRIPT FOR EXISTING DATABASES
-- ============================================================================
-- If you have an existing database created before these columns were added,
-- run the following ALTER TABLE statements to add missing columns.
-- You can safely ignore errors about columns already existing.
-- ============================================================================

-- Add particulars column (if it doesn't exist)
-- ALTER TABLE consumable_transactions 
-- ADD COLUMN particulars VARCHAR(255) AFTER beneficiary_name;

-- Add release_recipient column (if it doesn't exist)
-- ALTER TABLE consumable_transactions 
-- ADD COLUMN release_recipient VARCHAR(255) AFTER verified_by;

-- Add received_by_staff_name column (if it doesn't exist) - Changed from INT to VARCHAR for text input
-- ALTER TABLE consumable_transactions 
-- ADD COLUMN received_by_staff_name VARCHAR(255) AFTER release_recipient;

-- Add verified_by_supervisor_id column (if it doesn't exist)
-- ALTER TABLE consumable_transactions 
-- ADD COLUMN verified_by_supervisor_id INT AFTER received_by_staff_name;

-- Add borrow_transaction_id column to reusable_transactions (if it doesn't exist)
-- ALTER TABLE reusable_transactions 
-- ADD COLUMN borrow_transaction_id INT AFTER verified_by;

-- Add particulars column to reusable_transactions (if it doesn't exist)
-- ALTER TABLE reusable_transactions 
-- ADD COLUMN particulars VARCHAR(255) AFTER beneficiary_name;
-- 
-- Verify the column was added (optional verification query):
-- SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH 
-- FROM INFORMATION_SCHEMA.COLUMNS 
-- WHERE TABLE_SCHEMA = 'kabahagi_system' 
-- AND TABLE_NAME = 'reusable_transactions' 
-- AND COLUMN_NAME = 'particulars';

-- Add foreign key for borrow_transaction_id (if it doesn't exist)
-- SET FOREIGN_KEY_CHECKS=0;
-- ALTER TABLE reusable_transactions 
-- ADD CONSTRAINT fk_reusable_borrow_transaction 
-- FOREIGN KEY (borrow_transaction_id) REFERENCES reusable_transactions(id) ON DELETE SET NULL;
-- SET FOREIGN_KEY_CHECKS=1;

-- Add foreign keys (only if they don't already exist)
-- Note: If you get errors about foreign keys already existing, you can ignore them

-- Note: received_by_staff_name is now a VARCHAR field for text input, no foreign key needed

-- Add foreign key for verified_by_supervisor_id
-- SET FOREIGN_KEY_CHECKS=0;
-- ALTER TABLE consumable_transactions 
-- ADD CONSTRAINT fk_consumable_verified_by_supervisor 
-- FOREIGN KEY (verified_by_supervisor_id) REFERENCES supervisors(id) ON DELETE SET NULL;
-- SET FOREIGN_KEY_CHECKS=1;

-- ============================================================================
-- SUMMARY: OFFLINE DATA PERSISTENCE FEATURES
-- ============================================================================
-- 
-- ✅ All date/time fields use DEFAULT CURRENT_TIMESTAMP
--    - MySQL automatically uses your PC's system time
--    - No PHP code needed for timestamping
--    - Works completely offline
--
-- ✅ Data persists across:
--    - XAMPP restarts
--    - MySQL restarts  
--    - Laptop restarts
--    - XAMPP app closure
--
-- ✅ Data is stored locally in:
--    C:\xampp\mysql\data\kabahagi_system\
--
-- ✅ To backup your data:
--    1. Close XAMPP
--    2. Copy the folder: C:\xampp\mysql\data\kabahagi_system\
--    3. Save it to a safe location
--
-- ============================================================================
-- RESTOCK FUNCTIONALITY
-- ============================================================================
-- 
-- Restock feature allows adding inventory when current balance is 0:
-- 
-- ✅ CONSUMABLE ITEMS:
--    - Uses 'receipt' transaction type
--    - Adds quantity to current balance
--    - Can include purchase request no., particulars, beneficiary, purpose
--    - Automatically verified by default supervisor (LEMUEL LUMAGOD)
--
-- ✅ REUSABLE ITEMS:
--    - Uses 'beginning_inventory' transaction type
--    - Sets balance to the restocked quantity
--    - Can include beneficiary, purpose, condition notes
--    - Automatically verified by default supervisor (LEMUEL LUMAGOD)
--
-- ✅ RESTOCK BUTTON:
--    - Appears automatically when item balance reaches 0
--    - Available in inventory.php page
--    - Works for both consumable and reusable items
--    - No additional database schema changes required
--
-- ============================================================================
-- RECEIPT/RELEASE FUNCTIONALITY FOR CONSUMABLE ITEMS
-- ============================================================================
-- 
-- ✅ RECEIPT TRANSACTION:
--    - Adds quantity to current balance (restock functionality)
--    - Example: Balance 50, Receipt 50 → New Balance: 100
--    - Used to add inventory/stock to consumable items
--    - Can include purchase request no., particulars, beneficiary, purpose
--
-- ✅ RELEASE TRANSACTION:
--    - Deducts quantity from current balance
--    - Example: Balance 100, Release 50 → New Balance: 50
--    - Checks for sufficient stock before allowing release
--    - Used to consume/distribute consumable items
--
-- ✅ BALANCE CALCULATION:
--    - Beginning Balance: Current Balance + Quantity = New Balance
--    - Receipt: Current Balance + Quantity = New Balance
--    - Release: Current Balance - Quantity = New Balance
--    - All calculations are automatic and stored in balance_after field
--
-- ============================================================================
-- BORROW/RETURN FUNCTIONALITY FOR REUSABLE ITEMS
-- ============================================================================
-- 
-- ✅ BORROW TRANSACTION:
--    - Deducts quantity from current balance
--    - Example: Balance 100, Borrow 50 → New Balance: 50
--    - Status automatically set to 'in_use'
--    - Checks for sufficient stock before allowing borrow
--
-- ✅ RETURN TRANSACTION:
--    - Adds quantity back to current balance
--    - Example: Balance 50, Return 50 → New Balance: 100
--    - Status automatically set to 'returned'
--    - Can be linked to original borrow transaction via borrow_transaction_id
--
-- ✅ BALANCE CALCULATION:
--    - Beginning Inventory: Sets balance to quantity
--    - Borrow: Current Balance - Quantity = New Balance
--    - Return: Current Balance + Quantity = New Balance
--    - All calculations are automatic and stored in balance_after field
--
-- ============================================================================
-- ID RENUMBERING SCRIPT
-- ============================================================================
-- This script renumbers IDs in items and beneficiaries tables to start from 0, 1, 2, 3...
-- It also updates all foreign key references in related tables.
-- 
-- IMPORTANT: Backup your database before running this script!
-- To use this script, uncomment the section below and run it in phpMyAdmin or MySQL command line.
-- ============================================================================

-- Uncomment the following section to renumber IDs:

/*
USE kabahagi_system;

-- ============================================================================
-- STEP 1: Disable foreign key checks temporarily
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- STEP 2: Renumber ITEMS table IDs
-- ============================================================================

-- Create temporary table to store old_id -> new_id mapping for items
CREATE TEMPORARY TABLE IF NOT EXISTS items_id_mapping (
    old_id INT,
    new_id INT,
    PRIMARY KEY (old_id)
);

-- Insert mapping: assign new sequential IDs starting from 0
-- Using variable approach for compatibility with older MySQL versions
SET @row_number = -1;
INSERT INTO items_id_mapping (old_id, new_id)
SELECT id, @row_number := @row_number + 1 AS new_id
FROM items
ORDER BY id;

-- Update foreign keys in consumable_transactions
UPDATE consumable_transactions ct
INNER JOIN items_id_mapping m ON ct.item_id = m.old_id
SET ct.item_id = m.new_id;

-- Update foreign keys in reusable_transactions
UPDATE reusable_transactions rt
INNER JOIN items_id_mapping m ON rt.item_id = m.old_id
SET rt.item_id = m.new_id;

-- Update foreign keys in restock_history
UPDATE restock_history rh
INNER JOIN items_id_mapping m ON rh.item_id = m.old_id
SET rh.item_id = m.new_id;

-- Create temporary table with reordered items data
CREATE TEMPORARY TABLE IF NOT EXISTS items_temp AS
SELECT 
    m.new_id AS id,
    i.item_name,
    i.item_type,
    i.unit,
    i.description,
    i.created_at,
    i.updated_at
FROM items i
INNER JOIN items_id_mapping m ON i.id = m.old_id
ORDER BY m.new_id;

-- Clear items table
DELETE FROM items;

-- Insert reordered items with new IDs
INSERT INTO items (id, item_name, item_type, unit, description, created_at, updated_at)
SELECT id, item_name, item_type, unit, description, created_at, updated_at
FROM items_temp;

-- Drop temporary tables
DROP TEMPORARY TABLE IF EXISTS items_temp;
DROP TEMPORARY TABLE IF EXISTS items_id_mapping;

-- Reset AUTO_INCREMENT for items table
SET @max_id = (SELECT IFNULL(MAX(id), -1) FROM items);
SET @sql = CONCAT('ALTER TABLE items AUTO_INCREMENT = ', @max_id + 1);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- STEP 3: Renumber BENEFICIARIES table IDs
-- ============================================================================

-- Create temporary table to store old_id -> new_id mapping for beneficiaries
CREATE TEMPORARY TABLE IF NOT EXISTS beneficiaries_id_mapping (
    old_id INT,
    new_id INT,
    PRIMARY KEY (old_id)
);

-- Insert mapping: assign new sequential IDs starting from 0
-- Using variable approach for compatibility with older MySQL versions
SET @row_number = -1;
INSERT INTO beneficiaries_id_mapping (old_id, new_id)
SELECT id, @row_number := @row_number + 1 AS new_id
FROM beneficiaries
ORDER BY id;

-- Update foreign keys in consumable_transactions
UPDATE consumable_transactions ct
INNER JOIN beneficiaries_id_mapping m ON ct.beneficiary_id = m.old_id
SET ct.beneficiary_id = m.new_id;

-- Update foreign keys in reusable_transactions
UPDATE reusable_transactions rt
INNER JOIN beneficiaries_id_mapping m ON rt.beneficiary_id = m.old_id
SET rt.beneficiary_id = m.new_id;

-- Create temporary table with reordered beneficiaries data
CREATE TEMPORARY TABLE IF NOT EXISTS beneficiaries_temp AS
SELECT 
    m.new_id AS id,
    b.name,
    b.contact_info,
    b.address,
    b.created_at,
    b.updated_at
FROM beneficiaries b
INNER JOIN beneficiaries_id_mapping m ON b.id = m.old_id
ORDER BY m.new_id;

-- Clear beneficiaries table
DELETE FROM beneficiaries;

-- Insert reordered beneficiaries with new IDs
INSERT INTO beneficiaries (id, name, contact_info, address, created_at, updated_at)
SELECT id, name, contact_info, address, created_at, updated_at
FROM beneficiaries_temp;

-- Drop temporary tables
DROP TEMPORARY TABLE IF EXISTS beneficiaries_temp;
DROP TEMPORARY TABLE IF EXISTS beneficiaries_id_mapping;

-- Reset AUTO_INCREMENT for beneficiaries table
SET @max_id = (SELECT IFNULL(MAX(id), -1) FROM beneficiaries);
SET @sql = CONCAT('ALTER TABLE beneficiaries AUTO_INCREMENT = ', @max_id + 1);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- STEP 4: Re-enable foreign key checks
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- Verification queries (optional - run these to verify the changes)
-- ============================================================================
-- SELECT 'Items after renumbering:' AS info;
-- SELECT id, item_name, item_type, unit FROM items ORDER BY id;
-- 
-- SELECT 'Beneficiaries after renumbering:' AS info;
-- SELECT id, name, contact_info, address FROM beneficiaries ORDER BY id;
-- 
-- SELECT 'Sample consumable_transactions (first 5):' AS info;
-- SELECT id, item_id, beneficiary_id, transaction_type FROM consumable_transactions LIMIT 5;
-- 
-- SELECT 'Sample reusable_transactions (first 5):' AS info;
-- SELECT id, item_id, beneficiary_id, transaction_type FROM reusable_transactions LIMIT 5;

SELECT 'ID renumbering completed successfully!' AS status;
*/

