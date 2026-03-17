-- ============================================================================
-- Renumber IDs Script for Kabahagi System
-- ============================================================================
-- This script renumbers IDs in items and beneficiaries tables to start from 0, 1, 2, 3...
-- It also updates all foreign key references in related tables.
-- 
-- IMPORTANT: Backup your database before running this script!
-- ============================================================================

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

