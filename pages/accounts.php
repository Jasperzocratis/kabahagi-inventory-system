<?php
/**
 * Accounts Listing Page
 * Shows all user accounts stored in the `users` table.
 */

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/db.php';

// Handle delete account - MUST be before layout.php to prevent headers already sent error
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $user_id = (int)$_POST['user_id'];
    
    // Prevent deleting your own account
    $current_user = getCurrentUser();
    if ($user_id == $current_user['id']) {
        // Redirect with error message
        header('Location: accounts.php?error=' . urlencode('You cannot delete your own account.'));
        exit();
    } else {
        // Delete the account (permanently remove from database)
        $conn = getDBConnection();
        $query = "DELETE FROM users WHERE id = $user_id";
        if ($conn->query($query)) {
            // Redirect to prevent form resubmission
            header('Location: accounts.php?deleted=1');
            exit();
        } else {
            // Redirect with error message
            header('Location: accounts.php?error=' . urlencode('Error deleting account: ' . $conn->error));
            exit();
        }
    }
}

require_once __DIR__ . '/../includes/layout.php';

$page_title = 'Accounts - Kabahagi Inventory System';

$conn = getDBConnection();
$users = [];

$message = '';
$message_type = '';

// Check for success message from URL
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = 'Account deleted successfully.';
    $message_type = 'success';
}

// Check for error message from URL
if (isset($_GET['error'])) {
    $message = urldecode($_GET['error']);
    $message_type = 'danger';
}

// Pagination settings
$items_per_page = 10;
$account_page = isset($_GET['account_page']) ? max(1, (int)$_GET['account_page']) : 1;
$account_offset = ($account_page - 1) * $items_per_page;

// Get total count of users
$count_query = "SELECT COUNT(*) as total FROM users";
$count_result = $conn->query($count_query);
$account_total = 0;
if ($count_result) {
    $account_total = $count_result->fetch_assoc()['total'];
}
$account_total_pages = max(1, ceil($account_total / $items_per_page));

// Get paginated users
$result = $conn->query("SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY id DESC LIMIT $items_per_page OFFSET $account_offset");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<style>
    .accounts-page {
        max-width: 1100px;
        width: 100%;
    }
    
    @media (max-width: 768px) {
        .accounts-header {
            margin-bottom: 18px;
        }
        
        .accounts-title {
            font-size: 22px;
        }
        
        .accounts-subtitle {
            font-size: 13px;
        }
        
        .accounts-card {
            padding: 15px 15px 6px;
        }
    }
    
    @media (max-width: 575px) {
        .accounts-title {
            font-size: 20px;
        }
        
        .accounts-card {
            padding: 12px 12px 6px;
        }
    }

    .accounts-header {
        margin-bottom: 22px;
    }

    .accounts-title {
        font-size: 26px;
        font-weight: 700;
        margin: 0 0 4px;
        color: var(--text-primary);
    }

    .accounts-subtitle {
        font-size: 14px;
        color: var(--text-tertiary);
        margin: 0;
    }

    .accounts-card {
        background: var(--card-bg);
        border-radius: 10px;
        border: 1px solid var(--border-color);
        padding: 18px 18px 6px;
    }

    .accounts-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .accounts-card-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        color: var(--text-primary);
    }

    .accounts-card-title-icon {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        background: #28a745;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        color: #ffffff;
    }

    .accounts-table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .accounts-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 600px;
    }
    
    @media (max-width: 768px) {
        .accounts-table {
            font-size: 13px;
        }
        
        .accounts-table th,
        .accounts-table td {
            padding: 8px 10px;
        }
        
        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }
        
        .btn-edit,
        .btn-delete {
            width: 100%;
            justify-content: center;
        }
    }
    
    @media (max-width: 575px) {
        .accounts-table {
            font-size: 12px;
            min-width: 500px;
        }
        
        .accounts-table th,
        .accounts-table td {
            padding: 6px 8px;
        }
        
        .badge-role,
        .status-pill {
            font-size: 10px;
            padding: 2px 6px;
        }
    }

    .accounts-table thead {
        background: rgba(40, 167, 69, 0.06);
    }

    .accounts-table th,
    .accounts-table td {
        padding: 10px 12px;
        border-bottom: 1px solid var(--border-color);
        text-align: left;
    }

    .accounts-table th {
        font-weight: 600;
        color: var(--text-secondary);
        font-size: 13px;
    }

    .accounts-table tbody tr:hover {
        background: var(--table-hover-bg);
    }

    .badge-role {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .badge-role.admin {
        background: rgba(40, 167, 69, 0.15);
        color: #166534;
    }

    .badge-role.supervisor {
        background: rgba(16, 185, 129, 0.15);
        color: #115e59;
    }

    .badge-role.staff {
        background: rgba(59, 130, 246, 0.12);
        color: #1d4ed8;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
    }

    .status-pill.active {
        background: rgba(34, 197, 94, 0.15);
        color: #15803d;
    }

    .status-pill.inactive {
        background: rgba(248, 113, 113, 0.15);
        color: #b91c1c;
    }
    
    .empty-state {
        padding: 18px 4px 20px;
        font-size: 14px;
        color: var(--text-tertiary);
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
    
    .action-buttons {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    
    .btn-edit {
        background: #28a745;
        color: #ffffff;
        border: none;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s;
    }
    
    .btn-edit:hover {
        background: #218838;
    }
    
    .btn-delete {
        background: #dc3545;
        color: #ffffff;
        border: none;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s;
    }
    
    .btn-delete:hover {
        background: #c82333;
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
    
    /* Delete Confirmation Modal */
    .delete-modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 10000;
        align-items: center;
        justify-content: center;
    }
    
    .delete-modal-overlay.show {
        display: flex;
    }
    
    .delete-modal {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        width: 90%;
        max-width: 450px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        max-height: 90vh;
        overflow-y: auto;
    }
    
    @media (max-width: 575px) {
        .delete-modal {
            width: calc(100% - 30px);
            max-width: none;
        }
        
        .delete-modal-header {
            padding: 15px 20px;
        }
        
        .delete-modal-body {
            padding: 15px 20px;
        }
        
        .delete-modal-footer {
            padding: 12px 20px;
            flex-direction: column-reverse;
        }
        
        .delete-modal-btn {
            width: 100%;
            justify-content: center;
        }
    }
    
    .delete-modal-header {
        display: flex;
        align-items: center;
        padding: 20px 25px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .delete-modal-icon {
        width: 40px;
        height: 40px;
        background: #dc3545;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        flex-shrink: 0;
    }
    
    .delete-modal-icon svg {
        width: 20px;
        height: 20px;
        fill: #ffffff;
    }
    
    .delete-modal-title {
        flex: 1;
    }
    
    .delete-modal-title h3 {
        color: var(--text-primary);
        font-size: 18px;
        font-weight: 600;
        margin: 0 0 5px 0;
    }
    
    .delete-modal-title p {
        color: var(--text-secondary);
        font-size: 14px;
        margin: 0;
    }
    
    .delete-modal-body {
        padding: 20px 25px;
        display: flex;
        align-items: flex-start;
        gap: 15px;
    }
    
    .delete-modal-warning-icon {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
        margin-top: 2px;
    }
    
    .delete-modal-warning-icon svg {
        width: 100%;
        height: 100%;
    }
    
    .delete-modal-warning-text {
        color: var(--text-secondary);
        font-size: 14px;
        line-height: 1.5;
        flex: 1;
    }
    
    .delete-modal-footer {
        padding: 15px 25px;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .delete-modal-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .delete-modal-btn-cancel {
        background: var(--bg-tertiary);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
    }
    
    .delete-modal-btn-cancel:hover {
        background: var(--border-color);
    }
    
    .delete-modal-btn-delete {
        background: #dc3545;
        color: #ffffff;
    }
    
    .delete-modal-btn-delete:hover {
        background: #c82333;
    }
    
    .delete-modal-btn-delete svg {
        width: 16px;
        height: 16px;
        fill: #ffffff;
    }
</style>

<div class="accounts-page">
    <div class="accounts-header">
        <h1 class="accounts-title">Accounts</h1>
        <p class="accounts-subtitle">List of user accounts currently registered in the system.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="accounts-card">
        <div class="accounts-card-header">
            <div class="accounts-card-title">
                <div class="accounts-card-title-icon">👥</div>
                <span>Account Directory</span>
            </div>
        </div>

        <?php if (empty($users)): ?>
            <div class="empty-state">No accounts found.</div>
        <?php else: ?>
            <div class="accounts-table-wrapper">
            <table class="accounts-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $index => $user): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td>
                                <?php
                                    $role = $user['role'] ?? 'staff';
                                    $role_class = in_array($role, ['admin','supervisor','staff'], true) ? $role : 'staff';
                                ?>
                                <span class="badge-role <?php echo $role_class; ?>">
                                    <?php echo htmlspecialchars(ucfirst($role)); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($user['is_active'])): ?>
                                    <span class="status-pill active">Active</span>
                                <?php else: ?>
                                    <span class="status-pill inactive">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_account.php?id=<?php echo $user['id']; ?>" class="btn-edit">Edit</a>
                                    <button type="button" class="btn-delete" onclick="showDeleteAccountModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>')">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <!-- Accounts Pagination -->
            <?php if ($account_total > 0): ?>
                <div class="pagination-container">
                    <div class="pagination-info">
                        Showing <?php echo $account_offset + 1; ?> to <?php echo min($account_offset + $items_per_page, $account_total); ?> of <?php echo $account_total; ?> entries
                    </div>
                    <div class="pagination-controls">
                        <?php
                        $current_url = $_SERVER['PHP_SELF'];
                        $url_params = $_GET;
                        
                        $url_params['account_page'] = 1;
                        $first_url = $current_url . '?' . http_build_query($url_params);
                        
                        $url_params['account_page'] = max(1, $account_page - 1);
                        $prev_url = $current_url . '?' . http_build_query($url_params);
                        
                        $url_params['account_page'] = min($account_total_pages, $account_page + 1);
                        $next_url = $current_url . '?' . http_build_query($url_params);
                        
                        $url_params['account_page'] = $account_total_pages;
                        $last_url = $current_url . '?' . http_build_query($url_params);
                        ?>
                        
                        <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $account_page == 1 ? 'disabled' : ''; ?>" title="First page">
                            <span class="pagination-btn-icon">«</span>
                        </a>
                        <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $account_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                            <span class="pagination-btn-icon">&lt;</span>
                        </a>
                        
                        <?php
                        $start_page = max(1, $account_page - 1);
                        $end_page = min($account_total_pages, $account_page + 1);
                        
                        if ($start_page > 1) {
                            $url_params['account_page'] = 1;
                            $page_url = $current_url . '?' . http_build_query($url_params);
                            echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="pagination-btn disabled">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++) {
                            $url_params['account_page'] = $i;
                            $page_url = $current_url . '?' . http_build_query($url_params);
                            $active_class = $i == $account_page ? 'active' : '';
                            echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                        }
                        
                        if ($end_page < $account_total_pages) {
                            if ($end_page < $account_total_pages - 1) {
                                echo '<span class="pagination-btn disabled">...</span>';
                            }
                            $url_params['account_page'] = $account_total_pages;
                            $page_url = $current_url . '?' . http_build_query($url_params);
                            echo '<a href="' . $page_url . '" class="pagination-btn">' . $account_total_pages . '</a>';
                        }
                        ?>
                        
                        <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $account_page >= $account_total_pages ? 'disabled' : ''; ?>" title="Next page">
                            <span class="pagination-btn-icon">&gt;</span>
                        </a>
                        <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $account_page >= $account_total_pages ? 'disabled' : ''; ?>" title="Last page">
                            <span class="pagination-btn-icon">»</span>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Account Confirmation Modal -->
<div class="delete-modal-overlay" id="deleteAccountModal">
    <div class="delete-modal">
        <div class="delete-modal-header">
            <div class="delete-modal-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                </svg>
            </div>
            <div class="delete-modal-title">
                <h3>Confirm Delete</h3>
                <p>Are you sure you want to delete this account?</p>
            </div>
        </div>
        <div class="delete-modal-body">
            <div class="delete-modal-warning-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="#ffc107">
                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                </svg>
            </div>
            <div class="delete-modal-warning-text">
                This action cannot be undone. The account will be permanently removed from the system.
            </div>
        </div>
        <div class="delete-modal-footer">
            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="hideDeleteAccountModal()">Cancel</button>
            <form method="POST" id="deleteAccountForm" style="display: inline;">
                <input type="hidden" name="user_id" id="deleteAccountId">
                <button type="submit" name="delete_account" class="delete-modal-btn delete-modal-btn-delete">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                    </svg>
                    Delete
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function showDeleteAccountModal(accountId, accountName) {
        document.getElementById('deleteAccountId').value = accountId;
        document.getElementById('deleteAccountModal').classList.add('show');
    }
    
    function hideDeleteAccountModal() {
        document.getElementById('deleteAccountModal').classList.remove('show');
    }
    
    // Close modal when clicking outside
    document.getElementById('deleteAccountModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideDeleteAccountModal();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>




