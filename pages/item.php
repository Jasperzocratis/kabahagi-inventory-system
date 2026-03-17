<?php
/**
 * Individual Item Page
 * Handles both consumable and reusable items
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consumable_crud.php';
require_once __DIR__ . '/../includes/reusable_crud.php';
require_once __DIR__ . '/../includes/migrate.php';

// Run migrations to ensure database is up to date
runMigrations();

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item_type = isset($_GET['type']) ? $_GET['type'] : '';
$item_name = isset($_GET['name']) ? $_GET['name'] : '';

$item = getItem($item_id);
if (!$item) {
    header('Location: inventory.php');
    exit();
}

$current_user = getCurrentUser();

// Handle form submissions BEFORE layout.php to allow redirects
$message = '';
$message_type = '';

// Check for success/error messages from URL parameters
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $message = 'Transaction added successfully';
    $message_type = 'success';
}
if (isset($_GET['error'])) {
    $message = urldecode($_GET['error']);
    $message_type = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($item_type === 'consumable') {
            if (isset($_POST['add_transaction'])) {
            $data = [
                'item_id' => $item_id,
                'transaction_type' => $_POST['transaction_type'],
                'quantity' => $_POST['quantity'],
                'purchase_request_no' => $_POST['purchase_request_no'] ?? '',
                'particulars' => $_POST['particulars'] ?? '',
                'beneficiary_name' => $_POST['beneficiary_name'] ?? '',
                'purpose' => $_POST['purpose'] ?? '',
                'received_by' => !empty($_POST['received_by']) ? (int)$_POST['received_by'] : $current_user['id'],
                'released_by' => !empty($_POST['released_by']) ? (int)$_POST['released_by'] : (($_POST['transaction_type'] === 'release') ? $current_user['id'] : null),
                'verified_by' => !empty($_POST['verified_by']) ? (int)$_POST['verified_by'] : $current_user['id'],
                'release_recipient' => $_POST['release_recipient'] ?? '',
                'received_by_staff_name' => $_POST['received_by_staff_name'] ?? '',
                'released_by_staff_id' => !empty($_POST['released_by_staff_id']) ? (int)$_POST['released_by_staff_id'] : null,
                'verified_by_supervisor_id' => !empty($_POST['verified_by_supervisor_id']) ? (int)$_POST['verified_by_supervisor_id'] : null,
                'remarks' => $_POST['remarks'] ?? ''
            ];
            
            $result = addConsumableTransaction($data);
            if ($result['success']) {
                // Redirect to prevent message from showing on reload
                header('Location: item.php?type=' . $item_type . '&id=' . $item_id . '&name=' . urlencode($item['item_name']) . '&success=1');
                exit();
            } else {
                // Redirect with error message
                header('Location: item.php?type=' . $item_type . '&id=' . $item_id . '&name=' . urlencode($item['item_name']) . '&error=' . urlencode($result['message']));
                exit();
            }
        }
    } else {
        if (isset($_POST['add_transaction'])) {
            // Map staff/supervisor IDs to user IDs for reusable transactions
            // Since reusable_transactions uses received_by, released_by, verified_by (user fields)
            // we'll store the staff/supervisor IDs directly in those fields
            $data = [
                'item_id' => $item_id,
                'transaction_type' => $_POST['transaction_type'],
                'quantity' => $_POST['quantity'],
                'particulars' => $_POST['particulars'] ?? '',
                'beneficiary_name' => $_POST['beneficiary_name'] ?? '',
                'purpose' => $_POST['purpose'] ?? '',
                'status' => $_POST['status'] ?? 'available',
                'condition_notes' => $_POST['condition_notes'] ?? '',
                'received_by_staff_name' => $_POST['received_by_staff_name'] ?? '',
                'released_by_staff_id' => !empty($_POST['released_by_staff_id']) ? (int)$_POST['released_by_staff_id'] : null,
                'verified_by_supervisor_id' => !empty($_POST['verified_by_supervisor_id']) ? (int)$_POST['verified_by_supervisor_id'] : null,
                'current_user_id' => $current_user['id'], // Pass current user ID as fallback
                'remarks' => $_POST['remarks'] ?? ''
            ];
            
            $result = addReusableTransaction($data);
            if ($result['success']) {
                // Redirect to prevent message from showing on reload
                header('Location: item.php?type=' . $item_type . '&id=' . $item_id . '&name=' . urlencode($item['item_name']) . '&success=1');
                exit();
            } else {
                // Redirect with error message
                header('Location: item.php?type=' . $item_type . '&id=' . $item_id . '&name=' . urlencode($item['item_name']) . '&error=' . urlencode($result['message']));
                exit();
            }
        }
    }
}

// Get filters
$year = $_GET['year'] ?? '2026'; // Default to current year
$search = $_GET['search'] ?? '';

// Get current balance
if ($item_type === 'consumable') {
    $current_balance = getConsumableBalance($item_id);
    $transactions = getConsumableTransactions($item_id, null, null);
} else {
    $current_balance = getReusableBalance($item_id);
    $transactions = getReusableTransactions($item_id, null, null);
}

// Filter transactions by year
if ($year) {
    $transactions = array_filter($transactions, function($trans) use ($year) {
        $trans_year = date('Y', strtotime($trans['transaction_date']));
        return $trans_year == $year;
    });
}

// Filter by search term
if ($search) {
    $search_lower = strtolower($search);
    $transactions = array_filter($transactions, function($trans) use ($search_lower) {
        $searchable_text = strtolower(
            ($trans['purchase_request_no'] ?? '') . ' ' .
            ($trans['particulars'] ?? '') . ' ' .
            ($trans['beneficiary_name'] ?? '') . ' ' .
            ($trans['purpose'] ?? '') . ' ' .
            ($trans['remarks'] ?? '')
        );
        return strpos($searchable_text, $search_lower) !== false;
    });
}

// Re-index array after filtering
$transactions = array_values($transactions);

// Pagination settings
$items_per_page = 10;
$transaction_page = isset($_GET['transaction_page']) ? max(1, (int)$_GET['transaction_page']) : 1;
$transaction_total = count($transactions);
$transaction_total_pages = max(1, ceil($transaction_total / $items_per_page));
$transaction_offset = ($transaction_page - 1) * $items_per_page;

// Get paginated transactions
$transactions = array_slice($transactions, $transaction_offset, $items_per_page);

// Get beneficiaries for dropdown
require_once __DIR__ . '/../includes/db.php';
$conn = getDBConnection();
$beneficiaries_query = "SELECT * FROM beneficiaries ORDER BY name";
$beneficiaries_result = $conn->query($beneficiaries_query);
$beneficiaries = [];
if ($beneficiaries_result) {
    while ($row = $beneficiaries_result->fetch_assoc()) {
        $beneficiaries[] = $row;
    }
}

// Get users for dropdown
$users_query = "SELECT * FROM users WHERE is_active = 1 ORDER BY full_name";
$users_result = $conn->query($users_query);
$users = [];
if ($users_result) {
    while ($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get supervisors for dropdown
$supervisors_query = "SELECT * FROM supervisors WHERE is_active = 1 ORDER BY full_name";
$supervisors_result = $conn->query($supervisors_query);
$supervisors = [];
if ($supervisors_result) {
    while ($row = $supervisors_result->fetch_assoc()) {
        $supervisors[] = $row;
    }
}

// Get staff for dropdown
$staff_query = "SELECT * FROM staff WHERE is_active = 1 ORDER BY office_name, full_name";
$staff_result = $conn->query($staff_query);
$staff = [];
if ($staff_result) {
    while ($row = $staff_result->fetch_assoc()) {
        $staff[] = $row;
    }
}

// Set page title and include layout AFTER all data is loaded
$page_title = 'Item Details - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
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
        
        .current-balance {
            padding: 15px 20px;
        }
        
        .balance-value {
            font-size: 28px;
        }
        
        .form-section {
            padding: 20px;
        }
    }
    
    @media (max-width: 575px) {
        .page-title {
            font-size: 20px;
        }
        
        .current-balance {
            padding: 12px 15px;
        }
        
        .balance-value {
            font-size: 24px;
        }
        
        .balance-label {
            font-size: 12px;
        }
        
        .form-section {
            padding: 15px;
        }
        
        .section-title {
            font-size: 18px;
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
    
    .current-balance {
        background: var(--card-bg);
        padding: 20px 30px;
        border-radius: 8px;
        text-align: center;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .balance-label {
        font-size: 14px;
        color: var(--text-tertiary);
        margin-bottom: 5px;
    }
    
    .balance-value {
        font-size: 36px;
        font-weight: bold;
        color: #28a745;
    }
    
    .form-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 30px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .section-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #28a745;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-label {
        display: block;
        color: var(--text-secondary);
        margin-bottom: 8px;
        font-size: 14px;
        font-weight: 500;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 5px;
        color: var(--text-primary);
        font-size: 14px;
        transition: background-color 0.3s, border-color 0.3s, color 0.3s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #28a745;
    }
    
    .form-control::placeholder {
        color: var(--text-tertiary);
    }
    
    .btn-primary {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 12px 30px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-primary:hover {
        background: #218838;
    }
    
    .btn-secondary {
        background: var(--bg-tertiary);
        border: none;
        color: var(--text-primary);
        padding: 12px 30px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-secondary:hover {
        background: var(--bg-secondary);
    }
    
    .table-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    @media (max-width: 768px) {
        .table-section {
            padding: 15px;
        }
    }
    
    @media (max-width: 575px) {
        .table-section {
            padding: 12px;
        }
    }
    
    .table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 20px;
    }
    
    .table-dark {
        background: transparent;
        color: var(--text-primary);
        width: 100%;
        min-width: 800px;
    }
    
    .table-dark thead th {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-tertiary);
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        padding: 15px;
        text-align: left;
        white-space: nowrap;
    }
    
    .table-dark tbody td {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
        padding: 15px;
        white-space: nowrap;
    }
    
    .table-dark tbody tr:hover {
        background: var(--table-hover-bg);
    }
    
    @media (max-width: 768px) {
        .table-dark {
            min-width: 700px;
        }
        
        .table-dark thead th,
        .table-dark tbody td {
            padding: 12px 10px;
            font-size: 11px;
        }
    }
    
    @media (max-width: 575px) {
        .table-dark {
            min-width: 600px;
        }
        
        .table-dark thead th,
        .table-dark tbody td {
            padding: 10px 8px;
            font-size: 10px;
        }
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        color: #000000;
        border-left: 3px solid #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.15);
        color: #dc3545;
        border-left: 3px solid #dc3545;
    }
    
    /* Dark theme support for error messages */
    @media (prefers-color-scheme: dark) {
        .alert-danger {
            background: rgba(220, 53, 69, 0.25);
            color: #ff6b7a;
            border-left-color: #dc3545;
        }
    }
    
    /* Explicit dark theme class support */
    body.dark-theme .alert-danger,
    [data-theme="dark"] .alert-danger {
        background: rgba(220, 53, 69, 0.25);
        color: #ff6b7a;
        border-left-color: #dc3545;
    }
    
    .btn-group {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    @media (max-width: 575px) {
        .btn-group {
            flex-direction: column;
        }
        
        .btn-group .btn-primary,
        .btn-group .btn-secondary {
            width: 100%;
        }
    }
    
    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
    }
    
    /* Filter Bar Styles */
    .filter-bar {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        padding: 15px;
        background: var(--card-bg);
        border-radius: 8px;
        border: 1px solid var(--border-color);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .filter-search-wrapper {
        flex: 1;
        position: relative;
        display: flex;
        align-items: center;
    }
    
    .filter-icon {
        position: absolute;
        left: 12px;
        font-size: 16px;
        z-index: 1;
        pointer-events: none;
    }
    
    .filter-icon.search-icon {
        color: #28a745;
    }
    
    .filter-icon.select-icon {
        color: #28a745;
    }
    
    .filter-search {
        width: 100%;
        padding: 10px 15px 10px 40px;
        border: 1px solid var(--border-color);
        border-radius: 5px;
        background: var(--bg-primary);
        color: var(--text-primary);
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .filter-search:focus {
        outline: none;
        border-color: #28a745;
        box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.1);
    }
    
    .filter-select-wrapper {
        position: relative;
        min-width: 180px;
        display: flex;
        align-items: center;
    }
    
    .filter-select {
        width: 100%;
        padding: 10px 35px 10px 40px;
        border: 2px solid #28a745;
        border-radius: 5px;
        background: var(--bg-primary);
        color: var(--text-primary);
        font-size: 14px;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23333' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 12px;
        transition: all 0.3s;
    }
    
    .filter-select:focus {
        outline: none;
        box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.1);
    }
    
    .filter-select:hover {
        border-color: #218838;
    }
    
    /* Pagination Styles */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding: 15px 20px;
        background: var(--card-bg);
        border-radius: 8px;
        border: 1px solid var(--border-color);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        flex-wrap: wrap;
        gap: 15px;
    }
    
    @media (max-width: 768px) {
        .pagination-container {
            flex-direction: column;
            align-items: stretch;
            padding: 12px 15px;
        }
        
        .pagination-info {
            text-align: center;
            font-size: 13px;
        }
        
        .pagination-controls {
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .pagination-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            font-size: 13px;
        }
    }
    
    @media (max-width: 575px) {
        .pagination-container {
            padding: 10px 12px;
        }
        
        .pagination-info {
            font-size: 12px;
        }
        
        .pagination-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            font-size: 12px;
        }
    }
    
    .pagination-info {
        color: var(--text-secondary);
        font-size: 14px;
    }
    
    .pagination-controls {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .pagination-btn {
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        color: var(--text-primary);
        border-radius: 5px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s;
        text-decoration: none;
    }
    
    .pagination-btn:hover:not(.disabled):not(.active) {
        background: var(--bg-tertiary);
        border-color: #28a745;
        color: #28a745;
    }
    
    .pagination-btn.active {
        background: #28a745;
        border-color: #28a745;
        color: #ffffff;
        font-weight: 600;
    }
    
    .pagination-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }
    
    .pagination-btn-icon {
        font-size: 16px;
        font-weight: bold;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <div>
            <h1 class="page-title"><?php echo htmlspecialchars($item['item_name']); ?></h1>
            <p style="color: var(--text-tertiary); margin-top: 5px;"><?php echo ucfirst($item['item_type']); ?> Item</p>
        </div>
    </div>
    <div class="current-balance">
        <div class="balance-label">Current Balance</div>
        <div class="balance-value"><?php echo number_format($current_balance, 2); ?></div>
        <div style="font-size: 12px; color: var(--text-tertiary); margin-top: 5px;"><?php echo htmlspecialchars($item['unit']); ?></div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-section">
    <h2 class="section-title">Add Transaction</h2>
    <form method="POST" action="">
        <?php if ($item_type === 'consumable'): ?>
            <div class="form-group">
                <label class="form-label">Transaction Type *</label>
                <select name="transaction_type" class="form-control" required>
                    <option value="beginning_balance">Beginning Balance</option>
                    <option value="receipt">Receipt</option>
                    <option value="release">Release</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Quantity *</label>
                <input type="number" name="quantity" class="form-control" step="0.01" min="0" required placeholder="Enter quantity">
            </div>
            
            <div class="form-group">
                <label class="form-label">Purchase Request No.</label>
                <input type="text" name="purchase_request_no" class="form-control" placeholder="Enter purchase request number">
            </div>
        <?php else: ?>
            <div class="form-group">
                <label class="form-label">Transaction Type *</label>
                <select name="transaction_type" class="form-control" required>
                    <option value="beginning_inventory">Beginning Inventory</option>
                    <option value="borrow">Borrow</option>
                    <option value="return">Return</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Quantity *</label>
                <input type="number" name="quantity" class="form-control" min="1" required placeholder="Enter quantity">
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="available">Available</option>
                    <option value="in_use">In Use</option>
                    <option value="damaged">Damaged</option>
                    <option value="returned">Returned</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Condition Notes</label>
                <textarea name="condition_notes" class="form-control" rows="3" placeholder="Enter condition notes upon return"></textarea>
            </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label class="form-label">Particulars</label>
            <input type="text" name="particulars" class="form-control" placeholder="Enter particulars">
        </div>
        
        <div class="form-group">
            <label class="form-label">Name of beneficiary</label>
            <input type="text" name="beneficiary_name" class="form-control" list="beneficiaries" placeholder="Enter or select beneficiary">
            <datalist id="beneficiaries">
                <?php foreach ($beneficiaries as $ben): ?>
                    <option value="<?php echo htmlspecialchars($ben['name']); ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        
        <div class="form-group">
            <label class="form-label">Purpose</label>
            <input type="text" name="purpose" class="form-control" placeholder="Enter purpose">
        </div>
        
        <?php if ($item_type === 'consumable'): ?>
        <!-- Fields specific to consumable items (Drinking Water, Coffin) -->
        <div class="form-group">
            <label class="form-label">Release (recipient)</label>
            <input type="text" name="release_recipient" class="form-control" placeholder="Enter recipient name">
        </div>
        
        <div class="form-group">
            <label class="form-label">Name of Client</label>
            <input type="text" name="received_by_staff_name" class="form-control" placeholder="Enter name of client">
        </div>
        
        <div class="form-group">
            <label class="form-label">Released (Office staff)</label>
            <select name="released_by_staff_id" class="form-control">
                <option value="">Select office staff</option>
                <?php foreach ($staff as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['office_name'] . ' - ' . $s['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Verified by (Supervisor)</label>
            <select name="verified_by_supervisor_id" class="form-control">
                <option value="">Select supervisor</option>
                <?php foreach ($supervisors as $supervisor): ?>
                    <option value="<?php echo $supervisor['id']; ?>" <?php echo ($supervisor['full_name'] === 'LEMUEL LUMAGOD') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($supervisor['full_name'] . ' - Supervisor'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php else: ?>
        <!-- Fields for reusable items -->
        <div class="form-group">
            <label class="form-label">Name of Client</label>
            <input type="text" name="received_by_staff_name" class="form-control" placeholder="Enter name of client">
        </div>
        
        <div class="form-group">
            <label class="form-label">Released (Office staff)</label>
            <select name="released_by_staff_id" class="form-control">
                <option value="">Select office staff</option>
                <?php foreach ($staff as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['office_name'] . ' - ' . $s['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Verified by (Supervisor)</label>
            <select name="verified_by_supervisor_id" class="form-control">
                <option value="">Select supervisor</option>
                <?php foreach ($supervisors as $supervisor): ?>
                    <option value="<?php echo $supervisor['id']; ?>" <?php echo ($supervisor['full_name'] === 'LEMUEL LUMAGOD') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($supervisor['full_name'] . ' - Supervisor'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control" rows="3" placeholder="Enter remarks"></textarea>
        </div>
        
        <div class="btn-group">
            <button type="submit" name="add_transaction" class="btn-primary">Add Transaction</button>
            <button type="reset" class="btn-secondary">Clear</button>
        </div>
    </form>
</div>

<div class="table-section">
    <h2 class="section-title">Transaction History</h2>
    
    <div class="filter-bar">
        <div class="filter-search-wrapper">
            <span class="filter-icon search-icon">🔍</span>
            <input type="text" id="searchInput" class="filter-search" placeholder="Search by article, description, category, PAC, or unit/sections..." value="<?php echo htmlspecialchars($search ?? ''); ?>" onkeyup="filterTableSearch()">
        </div>
        <div class="filter-select-wrapper">
            <span class="filter-icon select-icon">📅</span>
            <select id="yearSelect" class="filter-select" onchange="filterTransactions()">
                <option value="">All Years</option>
                <option value="2024" <?php echo (isset($_GET['year']) && $_GET['year'] == '2024') ? 'selected' : ''; ?>>2024</option>
                <option value="2025" <?php echo (isset($_GET['year']) && $_GET['year'] == '2025') ? 'selected' : ''; ?>>2025</option>
                <option value="2026" <?php echo (isset($_GET['year']) && $_GET['year'] == '2026' || !isset($_GET['year'])) ? 'selected' : ''; ?>>2026</option>
            </select>
        </div>
    </div>
    
    <div class="table-wrapper">
    <table class="table-dark">
        <thead>
            <tr>
                <th>Date</th>
                <?php if ($item_type === 'consumable'): ?>
                    <th>Purchase Request No.</th>
                    <th>Particulars</th>
                    <th>Name of beneficiary</th>
                    <th>Purpose</th>
                    <th>Receipt (Number of <?php echo htmlspecialchars($item['unit']); ?>)</th>
                    <th>Release</th>
                    <th>Balance</th>
                    <th>Release (recipient)</th>
                    <th>Name of Client</th>
                    <th>Released (Office staff)</th>
                    <th>Verified by (Supervisor)</th>
                    <th>Remarks</th>
                <?php else: ?>
                    <th>Particulars</th>
                    <th>Name of beneficiary</th>
                    <th>Purpose</th>
                    <th>Quantity</th>
                    <th>Balance</th>
                    <th>Received by</th>
                    <th>Released by</th>
                    <th>Verified by</th>
                    <th>Remarks</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody id="transactionsTable">
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="<?php echo $item_type === 'consumable' ? '13' : '9'; ?>" style="text-align: center; color: var(--text-tertiary);">No transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $trans): ?>
                    <tr>
                        <td><?php echo date('m/d/Y', strtotime($trans['transaction_date'])); ?></td>
                        <?php if ($item_type === 'consumable'): ?>
                            <td><?php echo htmlspecialchars($trans['purchase_request_no'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['particulars'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['beneficiary_name'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['purpose'] ?: '-'); ?></td>
                            <td><?php echo ($trans['transaction_type'] === 'receipt' || $trans['transaction_type'] === 'beginning_balance') ? number_format($trans['quantity'], 2) : '-'; ?></td>
                            <td><?php echo $trans['transaction_type'] === 'release' ? number_format($trans['quantity'], 2) : '-'; ?></td>
                            <td><?php echo number_format($trans['balance_after'], 2); ?></td>
                            <td><?php echo htmlspecialchars($trans['release_recipient'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['received_by_staff_name'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars(($trans['staff_office_name'] && $trans['staff_full_name']) ? ($trans['staff_office_name'] . ' - ' . $trans['staff_full_name']) : '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['supervisor_full_name'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['remarks'] ?: '-'); ?></td>
                        <?php else: ?>
                            <td><?php echo htmlspecialchars($trans['particulars'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['beneficiary_name'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['purpose'] ?: '-'); ?></td>
                            <td><?php echo number_format($trans['quantity'], 0); ?></td>
                            <td><?php echo number_format($trans['balance_after'], 2); ?></td>
                            <td><?php echo htmlspecialchars($trans['received_by_staff_name'] ?: ($trans['received_by_name'] ?: '-')); ?></td>
                            <td><?php echo htmlspecialchars(($trans['staff_office_name'] && $trans['staff_full_name']) ? ($trans['staff_office_name'] . ' - ' . $trans['staff_full_name']) : ($trans['released_by_name'] ?: '-')); ?></td>
                            <td><?php echo htmlspecialchars($trans['verified_by_name'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($trans['remarks'] ?: '-'); ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Transactions Pagination -->
    <?php if ($transaction_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $transaction_offset + 1; ?> to <?php echo min($transaction_offset + $items_per_page, $transaction_total); ?> of <?php echo $transaction_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                
                $url_params['transaction_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['transaction_page'] = max(1, $transaction_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['transaction_page'] = min($transaction_total_pages, $transaction_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['transaction_page'] = $transaction_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $transaction_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $transaction_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                $start_page = max(1, $transaction_page - 1);
                $end_page = min($transaction_total_pages, $transaction_page + 1);
                
                if ($start_page > 1) {
                    $url_params['transaction_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $url_params['transaction_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    $active_class = $i == $transaction_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $transaction_total_pages) {
                    if ($end_page < $transaction_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $url_params['transaction_page'] = $transaction_total_pages;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $transaction_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $transaction_page >= $transaction_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $transaction_page >= $transaction_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function filterTransactions() {
    const year = document.getElementById('yearSelect').value;
    const search = document.getElementById('searchInput').value;
    const params = new URLSearchParams();
    params.set('id', '<?php echo $item_id; ?>');
    params.set('type', '<?php echo $item_type; ?>');
    params.set('name', '<?php echo urlencode($item_name); ?>');
    if (year) params.set('year', year);
    if (search) params.set('search', search);
    window.location.href = '?' + params.toString();
}

// Client-side search: filters table rows by any visible text in the row
function filterTableSearch() {
    const input = document.getElementById('searchInput');
    const filter = (input?.value || '').toLowerCase().trim();
    const tbody = document.getElementById('transactionsTable');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr'));
    let anyVisible = false;

    rows.forEach((row) => {
        // Keep the "No transactions found" row behavior intact
        const text = (row.textContent || '').toLowerCase();
        const shouldShow = filter === '' ? true : text.includes(filter);
        row.style.display = shouldShow ? '' : 'none';
        if (shouldShow) anyVisible = true;
    });

    // If there are rows but none match, show the "No transactions found" row if present
    const emptyRow = rows.find(r => (r.textContent || '').toLowerCase().includes('no transactions found'));
    if (emptyRow) {
        emptyRow.style.display = anyVisible ? 'none' : '';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

