<?php
/**
 * Restock History Page
 * Shows all restock transactions for consumable and reusable items
 */

$page_title = 'Restock History - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

// Pagination settings
$items_per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM restock_history";
$count_result = $conn->query($count_query);
$total = 0;
if ($count_result) {
    $total = $count_result->fetch_assoc()['total'];
}
$total_pages = max(1, ceil($total / $items_per_page));

// Get paginated restock history
$query = "SELECT rh.*, i.item_name, i.unit, 
          u1.full_name as restocked_by_name
          FROM restock_history rh
          LEFT JOIN items i ON rh.item_id = i.id
          LEFT JOIN users u1 ON rh.restocked_by = u1.id
          ORDER BY rh.restock_date DESC, rh.id DESC
          LIMIT $items_per_page OFFSET $offset";

$restock_history = [];
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $restock_history[] = $row;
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
    
    .page-title {
        font-size: 28px;
        font-weight: bold;
        color: var(--text-primary);
        margin: 0;
    }
    
    .data-table-container {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 20px;
        border: 1px solid var(--border-color);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        overflow-x: auto;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .data-table th {
        background: #f8f9fa;
        color: #333;
        font-weight: 600;
        padding: 12px;
        text-align: left;
        border-bottom: 2px solid #dee2e6;
        font-size: 14px;
    }
    
    [data-theme="dark"] .data-table th {
        background: #2d2d2d;
        color: #e0e0e0;
        border-bottom-color: #444;
    }
    
    .data-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-primary);
        font-size: 14px;
    }
    
    .data-table tr:hover {
        background: var(--bg-tertiary);
    }
    
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge-consumable {
        background: #e7f3ff;
        color: #0066cc;
    }
    
    .badge-reusable {
        background: #e8f5e9;
        color: #2e7d32;
    }
    
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding: 15px 20px;
        background: var(--card-bg);
        border-radius: 8px;
        border: 1px solid var(--border-color);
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
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title">Restock History</h1>
    </div>
</div>

<div class="data-table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Item Name</th>
                <th>Item Type</th>
                <th>Quantity</th>
                <th>Balance Before</th>
                <th>Balance After</th>
                <th>Particulars</th>
                <th>Restocked By</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($restock_history)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; color: var(--text-tertiary); padding: 40px;">
                        No restock history found
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($restock_history as $restock): ?>
                    <tr>
                        <td><?php echo date('m/d/Y H:i', strtotime($restock['restock_date'])); ?></td>
                        <td><?php echo htmlspecialchars($restock['item_name'] ?: '-'); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $restock['item_type']; ?>">
                                <?php echo ucfirst($restock['item_type']); ?>
                            </span>
                        </td>
                        <td><?php echo number_format($restock['quantity'], 2) . ' ' . htmlspecialchars($restock['unit']); ?></td>
                        <td><?php echo number_format($restock['balance_before'], 2); ?></td>
                        <td><?php echo number_format($restock['balance_after'], 2); ?></td>
                        <td><?php echo htmlspecialchars($restock['particulars'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($restock['restocked_by_name'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination-container">
        <div class="pagination-info">
            Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $items_per_page, $total); ?> of <?php echo $total; ?> entries
        </div>
        <div class="pagination-controls">
            <a href="?page=1" class="pagination-btn <?php echo $page == 1 ? 'disabled' : ''; ?>">First</a>
            <a href="?page=<?php echo max(1, $page - 1); ?>" class="pagination-btn <?php echo $page == 1 ? 'disabled' : ''; ?>">Previous</a>
            
            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
                <a href="?page=1" class="pagination-btn">1</a>
                <?php if ($start_page > 2): ?>
                    <span class="pagination-btn disabled">...</span>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <span class="pagination-btn disabled">...</span>
                <?php endif; ?>
                <a href="?page=<?php echo $total_pages; ?>" class="pagination-btn"><?php echo $total_pages; ?></a>
            <?php endif; ?>
            
            <a href="?page=<?php echo min($total_pages, $page + 1); ?>" class="pagination-btn <?php echo $page == $total_pages ? 'disabled' : ''; ?>">Next</a>
            <a href="?page=<?php echo $total_pages; ?>" class="pagination-btn <?php echo $page == $total_pages ? 'disabled' : ''; ?>">Last</a>
        </div>
    </div>
    <?php endif; ?>
</div>

