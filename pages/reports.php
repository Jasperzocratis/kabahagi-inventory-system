<?php
/**
 * Reports Page
 */

$page_title = 'Reports - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

// Get statistics
$total_items_query = "SELECT COUNT(*) as total FROM items";
$total_items_result = $conn->query($total_items_query);
$total_items = $total_items_result->fetch_assoc()['total'];

$total_consumable_query = "SELECT COUNT(*) as total FROM items WHERE item_type = 'consumable'";
$total_consumable_result = $conn->query($total_consumable_query);
$total_consumable = $total_consumable_result->fetch_assoc()['total'];

$total_reusable_query = "SELECT COUNT(*) as total FROM items WHERE item_type = 'reusable'";
$total_reusable_result = $conn->query($total_reusable_query);
$total_reusable = $total_reusable_result->fetch_assoc()['total'];

$total_transactions_query = "SELECT 
    (SELECT COUNT(*) FROM consumable_transactions) + 
    (SELECT COUNT(*) FROM reusable_transactions) as total";
$total_transactions_result = $conn->query($total_transactions_query);
$total_transactions = $total_transactions_result->fetch_assoc()['total'];

$total_beneficiaries_query = "SELECT COUNT(*) as total FROM beneficiaries";
$total_beneficiaries_result = $conn->query($total_beneficiaries_query);
$total_beneficiaries = $total_beneficiaries_result->fetch_assoc()['total'];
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
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        text-align: center;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .stat-value {
        font-size: 36px;
        font-weight: bold;
        color: #28a745;
        margin-bottom: 10px;
    }
    
    .stat-label {
        font-size: 14px;
        color: var(--text-tertiary);
    }
    
    .report-section {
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
    
    .btn-primary {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 12px 30px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    
    .btn-primary:hover {
        background: #218838;
    }

    .report-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .report-group-title {
        color: var(--text-primary);
        margin-bottom: 15px;
    }

    .report-action {
        display: flex;
        align-items: center;
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        text-decoration: none;
        font-size: 14px;
    }

    .action-btn svg {
        width: 16px;
        height: 16px;
    }

    .action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.12);
        text-decoration: none;
    }

    .report-btn-transactions {
        background: #e2f6e9;
        color: #0f7c34;
    }

    .report-btn-items {
        background: #e7f2ff;
        color: #0d6efd;
    }

    .report-btn-beneficiaries {
        background: #fff3e0;
        color: #e8891d;
    }

    .report-btn-print {
        background: #e8fff4;
        color: #11825c;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title">Reports</h1>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo $total_items; ?></div>
        <div class="stat-label">Total Items</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $total_consumable; ?></div>
        <div class="stat-label">Consumable Items</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $total_reusable; ?></div>
        <div class="stat-label">Reusable Items</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $total_transactions; ?></div>
        <div class="stat-label">Total Transactions</div>
    </div>
</div>

<div class="report-section">
    <h2 class="section-title">Available Reports</h2>
    <div class="report-grid">
        <div>
            <h3 class="report-group-title">Inventory Reports</h3>
            <div class="report-action">
                <a href="transactions.php" class="action-btn report-btn-transactions">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h7l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2zM9.35 17L11 14.62 12.65 17h2.1l-2.58-3.73L14.67 9h-2.05l-1.62 2.76L9.38 9H7.35l2.43 4.27L7.11 17h2.24z"/>
                    </svg>
                    <span>View All Transactions</span>
                </a>
            </div>
        </div>
        <div>
            <h3 class="report-group-title">Item Reports</h3>
            <div class="report-action">
                <a href="item_reports.php" class="action-btn report-btn-items">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M6 2a2 2 0 00-2 2v16c0 1.1.9 2 2 2h7l5-5V4a2 2 0 00-2-2H6zm9 14h3.5L15 19.5V16zM8 7h8v2H8V7zm0 4h5v2H8v-2z"/>
                    </svg>
                    <span>View Inventory Items</span>
                </a>
            </div>
        </div>
        <div>
            <h3 class="report-group-title">Beneficiary Reports</h3>
            <div class="report-action">
                <a href="beneficiary_reports.php" class="action-btn report-btn-beneficiaries">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    <span>View All Beneficiaries</span>
                </a>
            </div>
        </div>
        <!-- Print Reports block intentionally removed -->
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>



