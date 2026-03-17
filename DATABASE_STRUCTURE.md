# Kabahagi System - Database Structure Documentation

## Overview

This inventory management system handles two types of items:
1. **Consumable Items** (Drinking Water, Coffin) - Track receipt and release
2. **Reusable Items** (Tent, Chairs, Tables, Water Heater, Oxygen) - Track borrow and return

## Database Schema

### Table: `items`
Stores all inventory items with their type classification.

**Columns:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `item_name` (VARCHAR(100), UNIQUE) - Name of the item
- `item_type` (ENUM: 'consumable', 'reusable') - Item category
- `unit` (VARCHAR(50)) - Unit of measurement (gallons, pcs, etc.)
- `description` (TEXT) - Optional description
- `created_at`, `updated_at` (TIMESTAMP)

**Default Items:**
- Drinking Water (consumable, gallons)
- Coffin (consumable, pcs)
- Tent (reusable, pcs)
- Chairs (reusable, pcs)
- Tables (reusable, pcs)
- Water Heater (reusable, pcs)
- Oxygen (reusable, pcs)

---

### Table: `consumable_transactions`
Tracks all transactions for consumable items (Drinking Water, Coffin).

**Columns:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `item_id` (INT, FOREIGN KEY → items.id)
- `transaction_date` (DATETIME, DEFAULT CURRENT_TIMESTAMP)
- `transaction_type` (ENUM: 'receipt', 'release', 'beginning_balance')
- `purchase_request_no` (VARCHAR(100))
- `beneficiary_id` (INT, FOREIGN KEY → beneficiaries.id, NULLABLE)
- `beneficiary_name` (VARCHAR(255))
- `purpose` (VARCHAR(255))
- `quantity` (DECIMAL(10,2)) - Quantity received/released
- `balance_after` (DECIMAL(10,2)) - **AUTO-COMPUTED** balance after transaction
- `received_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `released_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `verified_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `remarks` (TEXT)
- `created_at`, `updated_at` (TIMESTAMP)

**Features:**
- ✅ Auto-computes `balance_after` based on transaction type
- ✅ Prevents release if insufficient stock
- ✅ Tracks who received/released/verified items
- ✅ Stores beneficiary information

---

### Table: `reusable_transactions`
Tracks all transactions for reusable items (Tent, Chairs, Tables, Water Heater, Oxygen).

**Columns:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `item_id` (INT, FOREIGN KEY → items.id)
- `transaction_date` (DATETIME, DEFAULT CURRENT_TIMESTAMP)
- `transaction_type` (ENUM: 'borrow', 'return', 'beginning_inventory')
- `beneficiary_id` (INT, FOREIGN KEY → beneficiaries.id, NULLABLE)
- `beneficiary_name` (VARCHAR(255))
- `purpose` (VARCHAR(255))
- `quantity` (INT) - Number of items borrowed/returned
- `balance_after` (INT) - **AUTO-COMPUTED** available count after transaction
- `borrow_date` (DATETIME, NULLABLE) - Auto-set when borrowing
- `return_date` (DATETIME, NULLABLE) - Auto-set when returning
- `status` (ENUM: 'available', 'in_use', 'damaged', 'returned')
- `condition_notes` (TEXT) - Notes about item condition upon return
- `received_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `released_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `verified_by` (INT, FOREIGN KEY → users.id, NULLABLE)
- `remarks` (TEXT)
- `created_at`, `updated_at` (TIMESTAMP)

**Features:**
- ✅ Auto-computes `balance_after` based on transaction type
- ✅ Prevents borrow if insufficient stock
- ✅ Tracks borrow/return dates automatically
- ✅ Status tracking (available, in use, damaged)
- ✅ Condition notes for returned items

---

### Table: `beneficiaries`
Stores beneficiary/recipient information.

**Columns:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `name` (VARCHAR(255))
- `contact_info` (VARCHAR(255))
- `address` (TEXT)
- `created_at`, `updated_at` (TIMESTAMP)

---

### Table: `users`
Stores user information (who received/released/verified items).

**Columns:**
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `username` (VARCHAR(100), UNIQUE)
- `full_name` (VARCHAR(255))
- `role` (VARCHAR(50)) - supervisor, admin, staff
- `created_at`, `updated_at` (TIMESTAMP)

**Default Users:**
- supervisor (Supervisor)
- admin (Administrator)
- staff (Staff Member)

---

## CRUD Functions

### Consumable Items (`includes/consumable_crud.php`)

1. **`addConsumableTransaction($data)`**
   - Adds receipt, release, or beginning balance transaction
   - Auto-computes balance
   - Validates sufficient stock before release
   - Returns: `['success' => bool, 'message' => string, 'new_balance' => float]`

2. **`updateConsumableTransaction($transaction_id, $data)`**
   - Updates transaction details
   - Auto-recalculates all subsequent balances
   - Returns: `['success' => bool, 'message' => string]`

3. **`deleteConsumableTransaction($transaction_id)`**
   - Deletes transaction
   - Auto-recalculates all subsequent balances
   - Returns: `['success' => bool, 'message' => string]`

4. **`getConsumableTransactions($item_id, $date_from, $date_to)`**
   - Retrieves transactions with optional date filtering
   - Returns: Array of transactions

5. **`recalculateConsumableBalances($item_id, $from_transaction_id)`**
   - Recalculates balances (called automatically on update/delete)

---

### Reusable Items (`includes/reusable_crud.php`)

1. **`addReusableTransaction($data)`**
   - Adds borrow, return, or beginning inventory transaction
   - Auto-computes balance
   - Validates sufficient stock before borrow
   - Auto-sets borrow_date/return_date
   - Returns: `['success' => bool, 'message' => string, 'new_balance' => int]`

2. **`updateReusableTransaction($transaction_id, $data)`**
   - Updates transaction details
   - Auto-recalculates all subsequent balances
   - Returns: `['success' => bool, 'message' => string]`

3. **`deleteReusableTransaction($transaction_id)`**
   - Deletes transaction
   - Auto-recalculates all subsequent balances
   - Returns: `['success' => bool, 'message' => string]`

4. **`getReusableTransactions($item_id, $date_from, $date_to)`**
   - Retrieves transactions with optional date filtering
   - Returns: Array of transactions

5. **`getBorrowedItems($item_id)`**
   - Gets all items currently borrowed (status = 'in_use')
   - Returns: Array of borrowed items

6. **`recalculateReusableBalances($item_id, $from_transaction_id)`**
   - Recalculates balances (called automatically on update/delete)

---

### Helper Functions (`includes/functions.php`)

- `getConsumableBalance($item_id)` - Get current balance for consumable item
- `getReusableBalance($item_id)` - Get current balance for reusable item
- `getItem($item_id)` - Get item information
- `getItemsByType($type)` - Get all items by type (consumable/reusable)
- `getBeneficiary($identifier)` - Get beneficiary by ID or name
- `addOrGetBeneficiary($name)` - Add or get existing beneficiary
- `getUser($identifier)` - Get user by ID or username
- `formatDate($date)` - Format date for display
- `formatDateTime($datetime)` - Format datetime for display

---

## API Endpoints (`includes/actions.php`)

All endpoints return JSON responses.

### Consumable Item Endpoints:
- `POST includes/actions.php?action=add_consumable` - Add transaction
- `POST includes/actions.php?action=update_consumable` - Update transaction
- `POST includes/actions.php?action=delete_consumable` - Delete transaction
- `GET includes/actions.php?action=get_consumable_transactions&item_id=X&date_from=Y&date_to=Z` - Get transactions

### Reusable Item Endpoints:
- `POST includes/actions.php?action=add_reusable` - Add transaction
- `POST includes/actions.php?action=update_reusable` - Update transaction
- `POST includes/actions.php?action=delete_reusable` - Delete transaction
- `GET includes/actions.php?action=get_reusable_transactions&item_id=X&date_from=Y&date_to=Z` - Get transactions
- `GET includes/actions.php?action=get_borrowed_items&item_id=X` - Get borrowed items

---

## Usage Examples

### Add Beginning Balance (Consumable)
```php
require_once 'includes/consumable_crud.php';

$result = addConsumableTransaction([
    'item_id' => 1, // Drinking Water
    'transaction_type' => 'beginning_balance',
    'quantity' => 50,
    'received_by' => 1 // supervisor user ID
]);
```

### Add Release Transaction (Consumable)
```php
$result = addConsumableTransaction([
    'item_id' => 1, // Drinking Water
    'transaction_type' => 'release',
    'quantity' => 10,
    'beneficiary_name' => 'Juan dela Cruz',
    'purpose' => 'Burial Assistance',
    'released_by' => 1,
    'verified_by' => 1
]);
```

### Add Borrow Transaction (Reusable)
```php
require_once 'includes/reusable_crud.php';

$result = addReusableTransaction([
    'item_id' => 3, // Tent
    'transaction_type' => 'borrow',
    'quantity' => 2,
    'beneficiary_name' => 'Maria Santos',
    'purpose' => 'Community Event',
    'released_by' => 1
]);
```

### Add Return Transaction (Reusable)
```php
$result = addReusableTransaction([
    'item_id' => 3, // Tent
    'transaction_type' => 'return',
    'quantity' => 2,
    'beneficiary_name' => 'Maria Santos',
    'condition_notes' => 'Good condition, cleaned',
    'received_by' => 1,
    'status' => 'returned'
]);
```

---

## Auto-Computation Logic

### Consumable Items:
- **Receipt/Beginning Balance**: `new_balance = current_balance + quantity`
- **Release**: `new_balance = current_balance - quantity` (validates sufficient stock)

### Reusable Items:
- **Beginning Inventory**: `new_balance = quantity`
- **Borrow**: `new_balance = current_balance - quantity` (validates sufficient stock)
- **Return**: `new_balance = current_balance + quantity`

### Balance Recalculation:
When a transaction is updated or deleted, all subsequent transactions are automatically recalculated to maintain data integrity.

---

## Installation

1. **Run Installation Script:**
   - Visit: `http://localhost/kabahagi-system/database/install.php`
   - Click "Install Database"

2. **Or Manual Installation:**
   - Open phpMyAdmin
   - Import `database/schema.sql`

3. **Verify:**
   - Check database `kabahagi_system` exists
   - Verify all 5 tables are created
   - Check default items and users are inserted

---

## Security Notes

- After installation, delete or protect `database/install.php`
- Update database credentials in `includes/db.php` if needed
- Implement user authentication before using in production
- Sanitize all user inputs (functions use `escapeString()`)

---

## File Structure

```
kabahagi-system/
├── database/
│   ├── schema.sql          # Database schema
│   ├── install.php         # Installation script
│   └── README.md          # Setup guide
├── includes/
│   ├── db.php             # Database connection
│   ├── functions.php      # Helper functions
│   ├── consumable_crud.php # Consumable CRUD operations
│   ├── reusable_crud.php  # Reusable CRUD operations
│   └── actions.php        # API endpoints
└── index.php              # Main entry point
```











