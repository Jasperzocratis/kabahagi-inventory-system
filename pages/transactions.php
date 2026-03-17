<?php
/**
 * All Transactions Page
 */

$page_title = 'Transactions - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/consumable_crud.php';
require_once __DIR__ . '/../includes/reusable_crud.php';

// Get all transactions
$date_from = $_GET['date_from'] ?? null;
$date_to = $_GET['date_to'] ?? null;

require_once __DIR__ . '/../includes/db.php';
$conn = getDBConnection();

// Pagination settings
$items_per_page = 10;

// Consumable transactions pagination
$consumable_page = isset($_GET['consumable_page']) ? max(1, (int)$_GET['consumable_page']) : 1;
$consumable_offset = ($consumable_page - 1) * $items_per_page;

// Build consumable query with date filters
$consumable_base_query = "SELECT ct.*, i.item_name, i.unit,
                     u1.full_name as received_by_name,
                     u2.full_name as released_by_name,
                     u3.full_name as verified_by_name,
                     s.office_name as staff_office_name,
                     s.full_name as staff_full_name,
                     sup.full_name as supervisor_full_name
                     FROM consumable_transactions ct
                     LEFT JOIN items i ON ct.item_id = i.id
                     LEFT JOIN users u1 ON ct.received_by = u1.id
                     LEFT JOIN users u2 ON ct.released_by = u2.id
                     LEFT JOIN users u3 ON ct.verified_by = u3.id
                     LEFT JOIN staff s ON ct.released_by_staff_id = s.id
                     LEFT JOIN supervisors sup ON ct.verified_by_supervisor_id = sup.id";
$consumable_where = "";
if ($date_from) {
    $consumable_where = " WHERE DATE(ct.transaction_date) >= '" . escapeString($date_from) . "'";
    if ($date_to) {
        $consumable_where .= " AND DATE(ct.transaction_date) <= '" . escapeString($date_to) . "'";
    }
} elseif ($date_to) {
    $consumable_where = " WHERE DATE(ct.transaction_date) <= '" . escapeString($date_to) . "'";
}

// Get total count of consumable transactions
$consumable_count_query = "SELECT COUNT(*) as total FROM consumable_transactions ct" . $consumable_where;
$consumable_count_result = $conn->query($consumable_count_query);
$consumable_total = 0;
if ($consumable_count_result) {
    $consumable_total = $consumable_count_result->fetch_assoc()['total'];
}
$consumable_total_pages = max(1, ceil($consumable_total / $items_per_page));

// Get paginated consumable transactions
$consumable_query = $consumable_base_query . $consumable_where . " ORDER BY ct.transaction_date DESC LIMIT $items_per_page OFFSET $consumable_offset";
$consumable_transactions = [];
$result = $conn->query($consumable_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $consumable_transactions[] = $row;
    }
}

// Reusable transactions pagination
$reusable_page = isset($_GET['reusable_page']) ? max(1, (int)$_GET['reusable_page']) : 1;
$reusable_offset = ($reusable_page - 1) * $items_per_page;

// Build reusable query with date filters
$reusable_base_query = "SELECT rt.*, i.item_name, i.unit,
                   u1.full_name as received_by_name,
                   u2.full_name as released_by_name,
                   u3.full_name as verified_by_name,
                   s.office_name as staff_office_name,
                   s.full_name as staff_full_name
                   FROM reusable_transactions rt
                   LEFT JOIN items i ON rt.item_id = i.id
                   LEFT JOIN users u1 ON rt.received_by = u1.id
                   LEFT JOIN users u2 ON rt.released_by = u2.id
                   LEFT JOIN users u3 ON rt.verified_by = u3.id
                   LEFT JOIN staff s ON rt.released_by_staff_id = s.id";
$reusable_where = "";
if ($date_from) {
    $reusable_where = " WHERE DATE(rt.transaction_date) >= '" . escapeString($date_from) . "'";
    if ($date_to) {
        $reusable_where .= " AND DATE(rt.transaction_date) <= '" . escapeString($date_to) . "'";
    }
} elseif ($date_to) {
    $reusable_where = " WHERE DATE(rt.transaction_date) <= '" . escapeString($date_to) . "'";
}

// Get total count of reusable transactions
$reusable_count_query = "SELECT COUNT(*) as total FROM reusable_transactions rt" . $reusable_where;
$reusable_count_result = $conn->query($reusable_count_query);
$reusable_total = 0;
if ($reusable_count_result) {
    $reusable_total = $reusable_count_result->fetch_assoc()['total'];
}
$reusable_total_pages = max(1, ceil($reusable_total / $items_per_page));

// Get paginated reusable transactions
$reusable_query = $reusable_base_query . $reusable_where . " ORDER BY rt.transaction_date DESC LIMIT $items_per_page OFFSET $reusable_offset";
$reusable_transactions = [];
$result = $conn->query($reusable_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $reusable_transactions[] = $row;
    }
}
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
    }
    
    @media (max-width: 575px) {
        .page-title {
            font-size: 20px;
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
    
    .filter-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 30px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    @media (max-width: 768px) {
        .filter-section {
            padding: 15px;
        }
    }
    
    @media (max-width: 575px) {
        .filter-section {
            padding: 12px;
        }
    }

    .search-export-bar {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }
    
    @media (max-width: 768px) {
        .search-export-bar {
            gap: 10px;
        }
        
        .action-btn {
            padding: 8px 12px;
            font-size: 13px;
        }
    }
    
    @media (max-width: 575px) {
        .search-export-bar {
            flex-direction: column;
            align-items: stretch;
        }
        
        .action-btn {
            width: 100%;
            justify-content: center;
        }
    }

    .search-input-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 10px 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    }

    .search-input-wrapper svg {
        width: 18px;
        height: 18px;
        color: #28a745;
        flex-shrink: 0;
    }

    .search-input {
        flex: 1;
        border: none;
        background: transparent;
        outline: none;
        color: var(--text-primary);
        font-size: 14px;
    }

    .action-buttons {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
    }

    .action-btn svg {
        width: 16px;
        height: 16px;
    }

    .action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.12);
    }

    .export-excel {
        background: #e2f6e9;
        color: #0f7c34;
    }

    .export-pdf {
        background: #e7f2ff;
        color: #0d6efd;
    }

    .print-report {
        background: #e8fff4;
        color: #11825c;
    }

    .no-match-row td {
        text-align: center;
        color: #666;
        padding: 16px;
    }
    
    .filter-group {
        display: flex;
        gap: 15px;
        align-items: end;
        flex-wrap: wrap;
    }
    
    @media (max-width: 768px) {
        .filter-group {
            gap: 10px;
        }
    }
    
    @media (max-width: 575px) {
        .filter-group {
            flex-direction: column;
            align-items: stretch;
        }
        
        .form-group {
            width: 100%;
        }
        
        .btn-primary,
        .btn-secondary {
            width: 100%;
        }
    }
    
    .form-group {
        flex: 1;
    }
    
    .form-label {
        display: block;
        color: var(--text-secondary);
        margin-bottom: 8px;
        font-size: 14px;
    }
    
    .form-control {
        width: 100%;
        padding: 10px 15px;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 5px;
        color: var(--text-primary);
        font-size: 14px;
        transition: background-color 0.3s, border-color 0.3s, color 0.3s;
    }
    
    .btn-primary {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
    }
    
    .btn-secondary {
        background: var(--bg-tertiary);
        border: none;
        color: var(--text-primary);
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
    }
    
    .table-section {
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
    
    .table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 20px;
    }
    
    .table-dark {
        background: transparent;
        color: var(--text-primary);
        width: 100%;
        min-width: 1200px;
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
    
    @media (max-width: 991px) {
        .table-dark {
            min-width: 1000px;
        }
        
        .table-dark thead th,
        .table-dark tbody td {
            padding: 12px 10px;
            font-size: 12px;
        }
    }
    
    @media (max-width: 768px) {
        .table-dark {
            min-width: 900px;
        }
        
        .table-dark thead th,
        .table-dark tbody td {
            padding: 10px 8px;
            font-size: 11px;
        }
        
        .table-section {
            padding: 15px;
        }
        
        .section-title {
            font-size: 18px;
        }
    }
    
    @media (max-width: 575px) {
        .table-dark {
            min-width: 800px;
        }
        
        .table-dark thead th,
        .table-dark tbody td {
            padding: 8px 6px;
            font-size: 10px;
        }
        
        .table-section {
            padding: 12px;
        }
        
        .section-title {
            font-size: 16px;
        }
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
    }
    
    @media (max-width: 575px) {
        .pagination-container {
            padding: 10px 12px;
        }
        
        .pagination-info {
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
    
    @media (max-width: 768px) {
        .pagination-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            font-size: 13px;
        }
    }
    
    @media (max-width: 575px) {
        .pagination-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            font-size: 12px;
        }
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
        <h1 class="page-title">All Transactions</h1>
    </div>
</div>

<div class="filter-section search-export-bar">
    <div class="search-input-wrapper">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18.5a7.5 7.5 0 006.15-3.85z" />
        </svg>
        <input type="text" id="transactionSearch" class="search-input" placeholder="Search categories..." aria-label="Search transactions">
    </div>
    <div class="action-buttons">
        <a href="restock_history.php" class="action-btn" style="background: #fff3cd; color: #856404;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z"/>
            </svg>
            <span>Restock History</span>
        </a>
        <button type="button" class="action-btn export-excel" onclick="exportTransactionsToExcel()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h7l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2zM9.35 17L11 14.62 12.65 17h2.1l-2.58-3.73L14.67 9h-2.05l-1.62 2.76L9.38 9H7.35l2.43 4.27L7.11 17h2.24z"/>
            </svg>
            <span>Export Excel</span>
        </button>
        <button type="button" class="action-btn export-pdf" onclick="exportTransactionsToPDF()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M6 2a2 2 0 00-2 2v16c0 1.1.9 2 2 2h7l5-5V4a2 2 0 00-2-2H6zm9 14h3.5L15 19.5V16zM8 7h8v2H8V7zm0 4h8v2H8v-2z"/>
            </svg>
            <span>Export PDF</span>
        </button>
        <button type="button" class="action-btn print-report" onclick="printTransactionsReport()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M7 17h10v4H7v-4zm10-9V3H7v5h10zM5 8V1h14v7h1c1.1 0 2 .9 2 2v7h-4v5H6v-5H2v-7c0-1.1.9-2 2-2h1zm0 3H4v3h16v-3h-1H5z"/>
            </svg>
            <span>Print Report</span>
        </button>
    </div>
</div>

<div class="table-section">
    <h2 class="section-title">Consumable Transactions</h2>
    <div class="table-wrapper">
    <table class="table-dark exportable-table" id="consumableTable" data-title="Consumable Transactions">
        <thead>
            <tr>
                <th>Date</th>
                <th>Purchase Request No.</th>
                <th>Particulars</th>
                <th>Name of Beneficiary</th>
                <th>Purpose</th>
                <th>Receipt (Number of <?php echo !empty($consumable_transactions) ? htmlspecialchars($consumable_transactions[0]['unit']) : 'gallons'; ?>)</th>
                <th>Release</th>
                <th>Balance</th>
                <th>Release (Recipient)</th>
                <th>Name of Client</th>
                <th>Released (Office Staff)</th>
                <th>Verified By (Supervisor)</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($consumable_transactions)): ?>
                <tr class="no-data-row">
                    <td colspan="13" style="text-align: center; color: #666;">No consumable transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($consumable_transactions as $trans): ?>
                    <tr>
                        <td><?php echo date('m/d/Y', strtotime($trans['transaction_date'])); ?></td>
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
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
    
    <!-- Consumable Transactions Pagination -->
    <?php if ($consumable_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $consumable_offset + 1; ?> to <?php echo min($consumable_offset + $items_per_page, $consumable_total); ?> of <?php echo $consumable_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                if (isset($_GET['reusable_page'])) {
                    $url_params['reusable_page'] = $_GET['reusable_page'];
                }
                
                $url_params['consumable_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['consumable_page'] = max(1, $consumable_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['consumable_page'] = min($consumable_total_pages, $consumable_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['consumable_page'] = $consumable_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $consumable_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $consumable_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                $start_page = max(1, $consumable_page - 1);
                $end_page = min($consumable_total_pages, $consumable_page + 1);
                
                if ($start_page > 1) {
                    $url_params['consumable_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $url_params['consumable_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    $active_class = $i == $consumable_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $consumable_total_pages) {
                    if ($end_page < $consumable_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $url_params['consumable_page'] = $consumable_total_pages;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $consumable_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $consumable_page >= $consumable_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $consumable_page >= $consumable_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="table-section">
    <h2 class="section-title">Reusable Transactions</h2>
    <div class="table-wrapper">
    <table class="table-dark exportable-table" id="reusableTable" data-title="Reusable Transactions">
        <thead>
            <tr>
                <th>Date</th>
                <th>Particulars</th>
                <th>Name of Beneficiary</th>
                <th>Purpose</th>
                <th>Quantity</th>
                <th>Balance</th>
                <th>Received By</th>
                <th>Released By</th>
                <th>Verified By</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reusable_transactions)): ?>
                <tr class="no-data-row">
                    <td colspan="10" style="text-align: center; color: #666;">No reusable transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($reusable_transactions as $trans): ?>
                    <tr>
                        <td><?php echo date('m/d/Y', strtotime($trans['transaction_date'])); ?></td>
                        <td><?php echo htmlspecialchars($trans['particulars'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($trans['beneficiary_name'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($trans['purpose'] ?: '-'); ?></td>
                        <td><?php echo number_format($trans['quantity'], 0); ?> <?php echo htmlspecialchars($trans['unit']); ?></td>
                        <td><?php echo number_format($trans['balance_after'], 2); ?></td>
                        <td><?php echo htmlspecialchars($trans['received_by_staff_name'] ?: ($trans['received_by_name'] ?: '-')); ?></td>
                        <td><?php echo htmlspecialchars(($trans['staff_office_name'] && $trans['staff_full_name']) ? ($trans['staff_office_name'] . ' - ' . $trans['staff_full_name']) : ($trans['released_by_name'] ?: '-')); ?></td>
                        <td><?php echo htmlspecialchars($trans['verified_by_name'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($trans['remarks'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
    
    <!-- Reusable Transactions Pagination -->
    <?php if ($reusable_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $reusable_offset + 1; ?> to <?php echo min($reusable_offset + $items_per_page, $reusable_total); ?> of <?php echo $reusable_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                if (isset($_GET['consumable_page'])) {
                    $url_params['consumable_page'] = $_GET['consumable_page'];
                }
                
                $url_params['reusable_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['reusable_page'] = max(1, $reusable_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['reusable_page'] = min($reusable_total_pages, $reusable_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['reusable_page'] = $reusable_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $reusable_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $reusable_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                $start_page = max(1, $reusable_page - 1);
                $end_page = min($reusable_total_pages, $reusable_page + 1);
                
                if ($start_page > 1) {
                    $url_params['reusable_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $url_params['reusable_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    $active_class = $i == $reusable_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $reusable_total_pages) {
                    if ($end_page < $reusable_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $url_params['reusable_page'] = $reusable_total_pages;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $reusable_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $reusable_page >= $reusable_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $reusable_page >= $reusable_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    (function() {
        const searchInput = document.getElementById('transactionSearch');
        const tables = Array.from(document.querySelectorAll('.exportable-table'));
        const tableBodies = tables.map(table => table.querySelector('tbody'));

        function ensureNoMatchRow(tbody) {
            if (tbody.querySelector('.no-match-row')) {
                return;
            }
            const colCount = tbody.closest('table')?.querySelectorAll('thead th').length || 1;
            const row = document.createElement('tr');
            row.className = 'no-match-row';
            const cell = document.createElement('td');
            cell.colSpan = colCount;
            cell.textContent = 'No transactions match your search.';
            row.appendChild(cell);
            row.style.display = 'none';
            tbody.appendChild(row);
        }

        function filterTables(term) {
            const value = term.trim().toLowerCase();
            tableBodies.forEach(tbody => {
                ensureNoMatchRow(tbody);
                const dataRows = Array.from(tbody.querySelectorAll('tr')).filter(row => {
                    return !row.classList.contains('no-match-row') && !row.classList.contains('no-data-row');
                });
                const noDataRow = tbody.querySelector('.no-data-row');
                const noMatchRow = tbody.querySelector('.no-match-row');

                if (!dataRows.length) {
                    if (noDataRow) noDataRow.style.display = '';
                    if (noMatchRow) noMatchRow.style.display = 'none';
                    return;
                }

                let visibleCount = 0;
                dataRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    const matches = value === '' || text.includes(value);
                    row.style.display = matches ? '' : 'none';
                    if (matches) visibleCount++;
                });

                if (noMatchRow) {
                    noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
                }
                if (noDataRow) {
                    noDataRow.style.display = 'none';
                }
            });
        }

        function getVisibleRows(tbody) {
            return Array.from(tbody.querySelectorAll('tr')).filter(row => {
                const hidden = row.style.display === 'none';
                const helperRow = row.classList.contains('no-match-row') || row.classList.contains('no-data-row');
                return !hidden && !helperRow;
            });
        }

        function buildExportHTML() {
            let html = '';
            tables.forEach(table => {
                const tbody = table.querySelector('tbody');
                const visibleRows = getVisibleRows(tbody);
                if (!visibleRows.length) {
                    return;
                }
                const title = table.dataset.title || '';
                const header = table.tHead ? table.tHead.outerHTML : '';
                const rowsHTML = visibleRows.map(row => `<tr>${row.innerHTML}</tr>`).join('');
                html += `<h3 style="margin: 12px 0;">${title}</h3>`;
                html += `<table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">${header}<tbody>${rowsHTML}</tbody></table><br>`;
            });
            if (!html) {
                html = '<p>No transactions to export.</p>';
            }
            return html;
        }

        function exportTransactionsToExcel() {
            const html = buildExportHTML();
            const template = `
                <html>
                    <head><meta charset="UTF-8"></head>
                    <body>${html}</body>
                </html>
            `;
            const blob = new Blob([template], { type: 'application/vnd.ms-excel' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `transactions-${new Date().toISOString().slice(0, 10)}.xls`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        function openPrintableWindow() {
            const html = buildExportHTML();
            const printWindow = window.open('', '_blank', 'width=1200,height=800');
            const styles = `
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { border: 1px solid #ddd; padding: 8px; font-size: 12px; text-align: left; }
                    th { background: #f3f3f3; }
                    h3 { margin: 12px 0; }
                </style>
            `;
            printWindow.document.write(`<html><head><title>Transactions Report</title>${styles}</head><body><h2>All Transactions</h2>${html}</body></html>`);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        function exportTransactionsToPDF() {
            openPrintableWindow();
        }

        function printTransactionsReport() {
            openPrintableWindow();
        }

        if (searchInput) {
            searchInput.addEventListener('input', (e) => filterTables(e.target.value));
            filterTables('');
        }

        window.exportTransactionsToExcel = exportTransactionsToExcel;
        window.exportTransactionsToPDF = exportTransactionsToPDF;
        window.printTransactionsReport = printTransactionsReport;
    })();
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>