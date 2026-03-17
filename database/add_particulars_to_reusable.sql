-- ============================================================================
-- Add particulars column to reusable_transactions table
-- ============================================================================
-- Run this script if you have an existing database and need to add
-- the particulars column to the reusable_transactions table.
-- ============================================================================

USE kabahagi_system;

-- Add particulars column to reusable_transactions (if it doesn't exist)
-- Note: If the column already exists, you'll get an error which you can safely ignore
ALTER TABLE reusable_transactions 
ADD COLUMN particulars VARCHAR(255) AFTER beneficiary_name;

SELECT 'Particulars column added successfully to reusable_transactions table!' AS status;

