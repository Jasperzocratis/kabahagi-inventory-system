<?php
/**
 * Inventory Listing Page
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/consumable_crud.php';
require_once __DIR__ . '/../includes/reusable_crud.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/migrate.php';

// Run migrations to ensure database is up to date
runMigrations();

// Get filter type from URL FIRST (before any redirects)
$filter_type = isset($_GET['type']) ? $_GET['type'] : 'all';

$current_user = getCurrentUser();
$message = '';
$message_type = '';

// Handle consume action (BEFORE layout.php to allow redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['consume_item'])) {
    require_once __DIR__ . '/../includes/db.php';
    $conn = getDBConnection();
    
    $item_id = (int)$_POST['item_id'];
    $quantity = (float)$_POST['quantity'];
    
    // Get item info
    $item = getItem($item_id);
    if ($item && $item['item_type'] === 'consumable') {
        // Get default supervisor (LEMUEL LUMAGOD)
        $supervisor_query = "SELECT id FROM supervisors WHERE full_name = 'LEMUEL LUMAGOD' AND is_active = 1 LIMIT 1";
        $supervisor_result = $conn->query($supervisor_query);
        $supervisor_id = null;
        if ($supervisor_result && $supervisor_result->num_rows > 0) {
            $supervisor_id = $supervisor_result->fetch_assoc()['id'];
        }
        
        $data = [
            'item_id' => $item_id,
            'transaction_type' => 'release',
            'quantity' => $quantity,
            'purchase_request_no' => '',
            'particulars' => 'Personal Consumption',
            'beneficiary_name' => 'Internal Use',
            'purpose' => 'Personal consumption',
            'received_by' => $current_user['id'],
            'released_by' => $current_user['id'],
            'verified_by' => $current_user['id'],
            'release_recipient' => 'Internal',
            'received_by_staff_name' => '',
            'verified_by_supervisor_id' => $supervisor_id,
            'remarks' => ''
        ];
        
        $result = addConsumableTransaction($data);
        if ($result['success']) {
            // Redirect to prevent form resubmission (BEFORE any output)
            header('Location: inventory.php?type=' . $filter_type . '&consumed=1');
            exit();
        } else {
            $message = $result['message'];
            $message_type = 'danger';
        }
    }
}

// Handle add item action (BEFORE layout.php to allow redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    require_once __DIR__ . '/../includes/db.php';
    $conn = getDBConnection();

    $item_name = trim($_POST['item_name'] ?? '');
    $item_type = $_POST['item_type'] ?? '';
    $unit      = trim($_POST['unit'] ?? 'pcs');

    if ($item_name !== '' && in_array($item_type, ['consumable', 'reusable'], true)) {
        $name_esc = escapeString($item_name);
        $unit_esc = escapeString($unit);

        // Avoid duplicate item names
        $exists = $conn->query("SELECT id FROM items WHERE item_name = '{$name_esc}' LIMIT 1");
        if ($exists && $exists->num_rows === 0) {
            $insert_sql = "
                INSERT INTO items (item_name, item_type, unit, created_at, updated_at)
                VALUES ('{$name_esc}', '{$item_type}', '{$unit_esc}', NOW(), NOW())
            ";
            $conn->query($insert_sql);
        }
    }

    // Redirect back to inventory page to show updated list
    header('Location: inventory.php?type=' . $filter_type . '&added=1');
    exit();
}

// Handle restock action (BEFORE layout.php to allow redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restock_item'])) {
    require_once __DIR__ . '/../includes/db.php';
    $conn = getDBConnection();
    
    $item_id = (int)$_POST['item_id'];
    $quantity = (float)$_POST['quantity'];
    $item_type = $_POST['item_type'] ?? '';
    
    // Get item info
    $item = getItem($item_id);
    if ($item) {
        // Get default supervisor (LEMUEL LUMAGOD) for consumable transactions
        $supervisor_query = "SELECT id FROM supervisors WHERE full_name = 'LEMUEL LUMAGOD' AND is_active = 1 LIMIT 1";
        $supervisor_result = $conn->query($supervisor_query);
        $supervisor_id = null;
        if ($supervisor_result && $supervisor_result->num_rows > 0) {
            $supervisor_id = $supervisor_result->fetch_assoc()['id'];
        }
        
        // Get supervisor user account for reusable transactions (verified_by must be a user ID)
        $supervisor_user_query = "SELECT id FROM users WHERE role = 'supervisor' AND is_active = 1 LIMIT 1";
        $supervisor_user_result = $conn->query($supervisor_user_query);
        $supervisor_user_id = $current_user['id']; // Default to current user
        if ($supervisor_user_result && $supervisor_user_result->num_rows > 0) {
            $supervisor_user_id = $supervisor_user_result->fetch_assoc()['id'];
        }
        
        if ($item['item_type'] === 'consumable') {
            $data = [
                'item_id' => $item_id,
                'transaction_type' => 'receipt',
                'quantity' => $quantity,
                'particulars' => $_POST['particulars'] ?? 'Restock',
                'beneficiary_name' => '',
                'purpose' => 'Restock',
                'received_by' => $current_user['id'],
                'released_by' => null,
                'verified_by' => $current_user['id'],
                'release_recipient' => '',
                'received_by_staff_name' => '',
                'verified_by_supervisor_id' => $supervisor_id,
                'remarks' => 'Restocked from inventory page'
            ];
            
            // Get balance before transaction
            $balance_before = getConsumableBalance($item_id);
            
            $result = addConsumableTransaction($data);
            
            // Record in restock_history
            if ($result['success']) {
                $transaction_id = $conn->insert_id;
                $balance_after = getConsumableBalance($item_id);
                $particulars = $_POST['particulars'] ?? 'Restock';
                
                $restock_query = "INSERT INTO restock_history 
                                 (item_id, item_type, transaction_id, quantity, balance_before, balance_after, 
                                  particulars, restocked_by, verified_by, remarks) 
                                 VALUES 
                                 ($item_id, 'consumable', $transaction_id, $quantity, $balance_before, $balance_after, 
                                  " . ($particulars ? "'" . escapeString($particulars) . "'" : 'NULL') . ", 
                                  " . $current_user['id'] . ", " . $current_user['id'] . ", 
                                  'Restocked from inventory page')";
                $conn->query($restock_query);
            }
        } else {
            $data = [
                'item_id' => $item_id,
                'transaction_type' => 'beginning_inventory',
                'quantity' => (int)$quantity,
                'beneficiary_name' => '',
                'purpose' => 'Restock',
                'status' => 'available',
                'condition_notes' => '',
                'received_by_staff_name' => '',
                'released_by_staff_id' => null,
                'verified_by' => $supervisor_user_id, // Use user ID, not supervisor ID
                'remarks' => 'Restocked from inventory page'
            ];
            
            // Get balance before transaction
            $balance_before = getReusableBalance($item_id);
            
            $result = addReusableTransaction($data);
            
            // Record in restock_history
            if ($result['success']) {
                $transaction_id = $conn->insert_id;
                $balance_after = getReusableBalance($item_id);
                
                $particulars = $_POST['particulars'] ?? 'Restock';
                
                $restock_query = "INSERT INTO restock_history 
                                 (item_id, item_type, transaction_id, quantity, balance_before, balance_after, 
                                  particulars, restocked_by, verified_by, remarks) 
                                 VALUES 
                                 ($item_id, 'reusable', $transaction_id, " . (int)$quantity . ", $balance_before, $balance_after, 
                                  " . ($particulars ? "'" . escapeString($particulars) . "'" : 'NULL') . ", 
                                  " . $current_user['id'] . ", " . $supervisor_user_id . ", 
                                  'Restocked from inventory page')";
                $conn->query($restock_query);
            }
        }
        
        if ($result['success']) {
            header('Location: inventory.php?type=' . $filter_type . '&restocked=1');
            exit();
        } else {
            $message = $result['message'];
            $message_type = 'danger';
        }
    }
}

// Handle delete item action (BEFORE layout.php to allow redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    require_once __DIR__ . '/../includes/db.php';
    $conn = getDBConnection();

    $item_id = (int)($_POST['item_id'] ?? 0);
    if ($item_id > 0) {
        // Deleting an item will also remove its related transactions
        // because of ON DELETE CASCADE on the foreign keys.
        $conn->query("DELETE FROM items WHERE id = {$item_id} LIMIT 1");
    }

    header('Location: inventory.php?type=' . $filter_type . '&deleted=1');
    exit();
}

// Check for success message
if (isset($_GET['consumed']) && $_GET['consumed'] == '1') {
    $message = 'Stock consumed successfully';
    $message_type = 'success';
}
if (isset($_GET['added']) && $_GET['added'] == '1') {
    $message = 'Item added successfully';
    $message_type = 'success';
}
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = 'Item deleted successfully';
    $message_type = 'success';
}
if (isset($_GET['restocked']) && $_GET['restocked'] == '1') {
    $message = 'Item restocked successfully';
    $message_type = 'success';
}

// Now include layout.php AFTER all redirect logic
require_once __DIR__ . '/../includes/layout.php';

// Set page title based on filter
switch ($filter_type) {
    case 'consumable':
        $page_title = 'Consumable Items - Kabahagi Inventory System';
        $page_heading = 'Consumable Items';
        $page_subtitle = 'View and manage consumable inventory items';
        break;
    case 'reusable':
        $page_title = 'Reusable Items - Kabahagi Inventory System';
        $page_heading = 'Reusable Items';
        $page_subtitle = 'View and manage reusable inventory items';
        break;
    default:
        $page_title = 'All Items - Kabahagi Inventory System';
        $page_heading = 'All Items';
        $page_subtitle = 'View and manage all inventory items';
        break;
}

$consumable_items = getItemsByType('consumable');
$reusable_items = getItemsByType('reusable');
?>
<style>
    .page-header {
        margin-bottom: 30px;
    }
    
    .page-header-top {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }
    
    @media (max-width: 768px) {
        .page-header-top {
            gap: 10px;
        }
        
        .page-title {
            font-size: 22px;
        }
        
        .page-subtitle {
            font-size: 13px;
        }
    }
    
    @media (max-width: 575px) {
        .page-title {
            font-size: 20px;
        }
        
        .btn-primary {
            padding: 8px 16px;
            font-size: 14px;
        }
    }
    
    .back-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: 2px solid #28a745;
        background: transparent;
        color: #28a745;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 18px;
        text-decoration: none;
        flex-shrink: 0;
    }
    
    .back-button:hover {
        background: #28a745;
        color: #ffffff;
        transform: scale(1.05);
    }
    
    .back-button:active {
        transform: scale(0.95);
    }
    
    .page-title {
        font-size: 28px;
        font-weight: bold;
        color: var(--text-primary);
        margin: 0;
    }
    
    .page-subtitle {
        color: var(--text-tertiary);
        font-size: 14px;
    }
    
    .inventory-section {
        margin-bottom: 40px;
    }
    
    .section-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #28a745;
    }
    
    .item-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }
    
    @media (max-width: 991px) {
        .item-grid {
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
        }
    }
    
    @media (max-width: 768px) {
        .item-grid {
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }
        
        .item-card {
            padding: 15px;
        }
        
        .item-icon {
            width: 50px;
            height: 50px;
            font-size: 24px;
        }
        
        .item-name {
            font-size: 16px;
        }
        
        .item-stock-value {
            font-size: 20px;
        }
    }
    
    @media (max-width: 575px) {
        .item-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        
        .item-card {
            padding: 15px;
        }
        
        .item-actions {
            flex-direction: column;
            gap: 8px;
        }
        
        .btn-consume,
        .btn-view,
        .btn-restock {
            width: 100%;
        }
    }
    
    .item-card {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 20px;
        transition: all 0.3s;
        color: inherit;
        display: flex;
        flex-direction: column;
        border: 1px solid var(--border-color);
        position: relative;
    }
    
    .item-card-link {
        text-decoration: none;
        color: inherit;
        flex: 1;
        cursor: pointer;
    }
    
    .item-card-link:hover {
        opacity: 0.8;
    }
    
    .item-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(40, 167, 69, 0.3);
    }
    
    .item-icon {
        width: 60px;
        height: 60px;
        background: rgba(40, 167, 69, 0.2);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 15px;
    }
    
    .item-name {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 10px;
    }
    
    .item-type {
        font-size: 12px;
        color: var(--text-tertiary);
        text-transform: uppercase;
        margin-bottom: 5px;
    }
    
    .item-unit {
        font-size: 14px;
        color: var(--text-secondary);
        margin-bottom: 8px;
    }
    
    .item-stock {
        text-align: center;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--border-color);
    }
    
    .item-stock-label {
        font-size: 12px;
        color: var(--text-tertiary);
        margin-bottom: 5px;
    }
    
    .item-stock-value {
        font-size: 24px;
        font-weight: bold;
        color: #28a745;
        margin-bottom: 5px;
    }
    
    .item-stock-unit {
        font-size: 12px;
        color: var(--text-tertiary);
    }
    
    .item-actions {
        margin-top: 15px;
        display: flex;
        gap: 10px;
    }
    
    .btn-consume {
        background: #dc3545;
        border: none;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        flex: 1;
        transition: background 0.3s;
    }
    
    .btn-consume:hover {
        background: #c82333;
    }
    
    .btn-view {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        flex: 1;
        text-align: center;
        transition: background 0.3s;
    }
    
    .btn-view:hover {
        background: #218838;
        color: #ffffff;
        text-decoration: none;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
    }
    
    .modal.show {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .modal-content {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 30px;
        max-width: 500px;
        width: 90%;
        border: 1px solid var(--border-color);
        max-height: 90vh;
        overflow-y: auto;
    }
    
    @media (max-width: 575px) {
        .modal-content {
            padding: 20px;
            width: calc(100% - 30px);
            max-width: none;
        }
        
        .modal-title {
            font-size: 18px;
        }
        
        .modal-footer {
            flex-direction: column-reverse;
        }
        
        .modal-footer .btn-secondary,
        .modal-footer .btn-primary {
            width: 100%;
        }
    }
    
    .modal-header {
        margin-bottom: 20px;
    }
    
    .modal-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
    }
    
    .modal-body {
        margin-bottom: 20px;
    }
    
    .modal-footer {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        color: #28a745;
        border-left: 3px solid #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.2);
        color: #dc3545;
        border-left: 3px solid #dc3545;
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-label {
        display: block;
        color: var(--text-secondary);
        margin-bottom: 5px;
        font-size: 14px;
        font-weight: 500;
    }
    
    .form-control {
        width: 100%;
        padding: 10px 15px;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 5px;
        color: var(--text-primary);
        font-size: 14px;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #28a745;
    }
    
    .btn-secondary {
        background: var(--bg-tertiary);
        border: 1px solid var(--border-color);
        color: var(--text-primary);
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .btn-secondary:hover {
        background: var(--border-color);
    }
    
    .btn-primary {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .btn-primary:hover {
        background: #218838;
    }
    
    .add-item-modal-body-note {
        font-size: 12px;
        color: var(--text-tertiary);
        margin-top: 6px;
    }
    
    .btn-delete {
        background: transparent;
        border: 1px solid #dc3545;
        color: #dc3545;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s, color 0.3s;
        width: 100%;
        margin-top: 8px;
    }

    .btn-delete:hover {
        background: #dc3545;
        color: #ffffff;
    }
    
    .btn-restock {
        background: #ff9800;
        border: none;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        flex: 1;
        transition: background 0.3s;
        font-size: 14px;
    }
    
    .btn-restock:hover {
        background: #f57c00;
    }
    
    /* Delete confirmation modal */
    .delete-modal-header-icon {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        background: #fee2e2;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #b91c1c;
        font-size: 18px;
        margin-right: 10px;
    }

    .delete-modal-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0 0 2px;
    }

    .delete-modal-subtitle {
        font-size: 13px;
        color: var(--text-secondary);
        margin: 0;
    }

    .delete-modal-warning {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 6px;
        background: rgba(250, 204, 21, 0.08);
        border: 1px solid rgba(250, 204, 21, 0.4);
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 12px;
    }

    .delete-modal-warning-icon {
        color: #eab308;
        margin-top: 1px;
    }

    .btn-danger {
        background: #dc3545;
        border: none;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-danger:hover {
        background: #b91c1c;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title"><?php echo htmlspecialchars($page_heading); ?></h1>
        <div style="margin-left:auto;">
            <button type="button" class="btn-primary" onclick="openAddItemModal()">Add Item</button>
        </div>
    </div>
    <p class="page-subtitle"><?php echo htmlspecialchars($page_subtitle); ?></p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($filter_type === 'all' || $filter_type === 'consumable'): ?>
<div class="inventory-section">
    <h2 class="section-title">Consumable Items</h2>
    <div class="item-grid">
        <?php if (empty($consumable_items)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #999999;">
                <p>No consumable items found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($consumable_items as $item): 
                $available_stock = getConsumableBalance($item['id']);
            ?>
                <div class="item-card">
                    <a href="item.php?type=consumable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="item-card-link">
                        <div class="item-icon">📦</div>
                        <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                        <div class="item-type">Consumable</div>
                        <div class="item-unit">Unit: <?php echo htmlspecialchars($item['unit']); ?></div>
                        <div class="item-stock">
                            <div class="item-stock-label">Current Balance</div>
                            <div class="item-stock-value"><?php echo number_format($available_stock, 2); ?></div>
                            <div class="item-stock-unit"><?php echo htmlspecialchars($item['unit']); ?></div>
                        </div>
                    </a>
                    <div class="item-actions">
                        <?php if ($available_stock == 0): ?>
                            <button type="button" class="btn-restock" onclick="openRestockModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>', '<?php echo htmlspecialchars($item['unit']); ?>', 'consumable')">
                                Restock
                            </button>
                            <a href="item.php?type=consumable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="btn-view">
                                View
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn-consume" onclick="openConsumeModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>', '<?php echo htmlspecialchars($item['unit']); ?>', <?php echo $available_stock; ?>)">
                                Consume
                            </button>
                            <a href="item.php?type=consumable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="btn-view">
                                View
                            </a>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn-delete" onclick="openDeleteItemModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>')">Delete</button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($filter_type === 'all' || $filter_type === 'reusable'): ?>
<div class="inventory-section">
    <h2 class="section-title">Reusable Items</h2>
    <div class="item-grid">
        <?php if (empty($reusable_items)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #999999;">
                <p>No reusable items found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reusable_items as $item): 
                $available_stock = getReusableBalance($item['id']);
            ?>
                <div class="item-card">
                    <a href="item.php?type=reusable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="item-card-link">
                        <div class="item-icon">🔄</div>
                        <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                        <div class="item-type">Reusable</div>
                        <div class="item-unit">Unit: <?php echo htmlspecialchars($item['unit']); ?></div>
                        <div class="item-stock">
                            <div class="item-stock-label">Current Balance</div>
                            <div class="item-stock-value"><?php echo number_format($available_stock, 0); ?></div>
                            <div class="item-stock-unit"><?php echo htmlspecialchars($item['unit']); ?></div>
                        </div>
                    </a>
                    <div class="item-actions">
                        <?php if ($available_stock == 0): ?>
                            <button type="button" class="btn-restock" onclick="openRestockModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>', '<?php echo htmlspecialchars($item['unit']); ?>', 'reusable')">
                                Restock
                            </button>
                            <a href="item.php?type=reusable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="btn-view">
                                View
                            </a>
                        <?php else: ?>
                            <a href="item.php?type=reusable&id=<?php echo $item['id']; ?>&name=<?php echo urlencode($item['item_name']); ?>" class="btn-view" style="width: 100%;">
                                View
                            </a>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn-delete" onclick="openDeleteItemModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>')">Delete</button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Consume Modal -->
<div class="modal" id="consumeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Consume Stock</h3>
        </div>
        <form method="POST" action="" id="consumeForm">
            <div class="modal-body">
                <input type="hidden" name="item_id" id="consumeItemId">
                <div class="form-group">
                    <label class="form-label">Item</label>
                    <input type="text" class="form-control" id="consumeItemName" readonly style="background: var(--bg-tertiary);">
                </div>
                <div class="form-group">
                    <label class="form-label">Available Stock</label>
                    <input type="text" class="form-control" id="consumeAvailableStock" readonly style="background: var(--bg-tertiary);">
                </div>
                <div class="form-group">
                    <label class="form-label">Quantity to Consume *</label>
                    <input type="number" name="quantity" class="form-control" step="0.01" min="0.01" required placeholder="Enter quantity">
                    <small style="color: var(--text-tertiary);">Unit: <span id="consumeUnit"></span></small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeConsumeModal()">Cancel</button>
                <button type="submit" name="consume_item" class="btn-primary">Consume</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal" id="addItemModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Add New Item</h3>
        </div>
        <form method="POST" action="" id="addItemForm">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Item Name *</label>
                    <input type="text" name="item_name" class="form-control" required placeholder="Enter item name">
                </div>
                <div class="form-group">
                    <label class="form-label">Item Type *</label>
                    <select name="item_type" class="form-control" required>
                        <option value="consumable">Consumable Item</option>
                        <option value="reusable">Reusable Item</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Unit</label>
                    <input type="text" name="unit" class="form-control" placeholder="e.g. pcs, gallons" value="pcs">
                    <div class="add-item-modal-body-note">
                        New items will immediately appear in the corresponding list once added.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeAddItemModal()">Cancel</button>
                <button type="submit" name="add_item" class="btn-primary">Add</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Item Confirmation Modal -->
<div class="modal" id="deleteItemModal">
    <div class="modal-content">
        <div class="modal-header" style="display:flex; align-items:center; margin-bottom:12px;">
            <div class="delete-modal-header-icon">🗑</div>
            <div>
                <h3 class="delete-modal-title">Confirm Delete</h3>
                <p class="delete-modal-subtitle">
                    Are you sure you want to delete this item?
                </p>
            </div>
        </div>
        <div class="modal-body">
            <div style="font-size:14px; color:var(--text-secondary); margin-bottom:6px;">
                <strong id="deleteItemNameLabel"></strong>
            </div>
            <div class="delete-modal-warning">
                <span class="delete-modal-warning-icon">⚠️</span>
                <span>
                    This action cannot be undone. The item and all its related records
                    will be permanently removed from the system.
                </span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" id="deleteItemCancelBtn">Cancel</button>
            <button type="button" class="btn-danger" id="deleteItemConfirmBtn">Delete</button>
        </div>
    </div>
</div>

<!-- Hidden form for delete action -->
<form method="POST" action="" id="deleteItemForm" style="display:none;">
    <input type="hidden" name="item_id" id="deleteItemId">
    <input type="hidden" name="delete_item" value="1">
</form>

<!-- Restock Modal -->
<div class="modal" id="restockModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Restock Item</h3>
        </div>
        <form method="POST" action="" id="restockForm">
            <input type="hidden" name="item_id" id="restockItemId">
            <input type="hidden" name="item_type" id="restockItemType">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Item</label>
                    <input type="text" class="form-control" id="restockItemName" readonly style="background: var(--bg-tertiary);">
                </div>
                <div class="form-group">
                    <label class="form-label">Quantity to Restock *</label>
                    <input type="number" name="quantity" class="form-control" step="0.01" min="0.01" required placeholder="Enter quantity">
                    <small style="color: var(--text-tertiary);">Unit: <span id="restockUnit"></span></small>
                </div>
                <div class="form-group" id="restockParticularsGroup">
                    <label class="form-label">Particulars</label>
                    <input type="text" name="particulars" class="form-control" placeholder="Enter particulars" value="Restock">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeRestockModal()">Cancel</button>
                <button type="submit" name="restock_item" class="btn-primary">Restock</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openConsumeModal(itemId, itemName, unit, availableStock) {
        document.getElementById('consumeItemId').value = itemId;
        document.getElementById('consumeItemName').value = itemName;
        document.getElementById('consumeAvailableStock').value = parseFloat(availableStock).toFixed(2) + ' ' + unit;
        document.getElementById('consumeUnit').textContent = unit;
        document.getElementById('consumeModal').classList.add('show');
        
        // Set max value for quantity input
        const quantityInput = document.querySelector('#consumeForm input[name="quantity"]');
        quantityInput.setAttribute('max', availableStock);
    }
    
    function closeConsumeModal() {
        document.getElementById('consumeModal').classList.remove('show');
        document.getElementById('consumeForm').reset();
    }
    
    // Close modal when clicking outside
    document.getElementById('consumeModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeConsumeModal();
        }
    });

    // Add Item Modal helpers
    function openAddItemModal() {
        document.getElementById('addItemModal').classList.add('show');
        document.getElementById('addItemForm').reset();
    }
    
    function closeAddItemModal() {
        document.getElementById('addItemModal').classList.remove('show');
        document.getElementById('addItemForm').reset();
    }
    
    document.getElementById('addItemModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeAddItemModal();
        }
    });
    
    // Delete Item Modal helpers
    const deleteItemModal = document.getElementById('deleteItemModal');
    const deleteItemNameLabel = document.getElementById('deleteItemNameLabel');
    const deleteItemIdInput = document.getElementById('deleteItemId');
    const deleteItemCancelBtn = document.getElementById('deleteItemCancelBtn');
    const deleteItemConfirmBtn = document.getElementById('deleteItemConfirmBtn');
    const deleteItemForm = document.getElementById('deleteItemForm');

    function openDeleteItemModal(itemId, itemName) {
        if (!deleteItemModal) return;
        deleteItemIdInput.value = itemId;
        deleteItemNameLabel.textContent = itemName;
        deleteItemModal.classList.add('show');
    }

    function closeDeleteItemModal() {
        if (!deleteItemModal) return;
        deleteItemModal.classList.remove('show');
        deleteItemIdInput.value = '';
        deleteItemNameLabel.textContent = '';
    }

    if (deleteItemCancelBtn) {
        deleteItemCancelBtn.addEventListener('click', function () {
            closeDeleteItemModal();
        });
    }

    if (deleteItemConfirmBtn) {
        deleteItemConfirmBtn.addEventListener('click', function () {
            if (deleteItemForm && deleteItemIdInput.value) {
                deleteItemForm.submit();
            }
        });
    }

    if (deleteItemModal) {
        deleteItemModal.addEventListener('click', function (e) {
            if (e.target === deleteItemModal) {
                closeDeleteItemModal();
            }
        });
    }
    
    // Restock Modal helpers
    function openRestockModal(itemId, itemName, unit, itemType) {
        document.getElementById('restockItemId').value = itemId;
        document.getElementById('restockItemType').value = itemType;
        document.getElementById('restockItemName').value = itemName;
        document.getElementById('restockUnit').textContent = unit;
        
        // Show/hide fields based on item type
        const particularsGroup = document.getElementById('restockParticularsGroup');
        
        // Show particulars field for both consumable and reusable items
        particularsGroup.style.display = 'block';
        
        document.getElementById('restockModal').classList.add('show');
    }
    
    function closeRestockModal() {
        document.getElementById('restockModal').classList.remove('show');
        document.getElementById('restockForm').reset();
    }
    
    // Close modal when clicking outside
    document.getElementById('restockModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeRestockModal();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>



