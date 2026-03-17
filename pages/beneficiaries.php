<?php
/**
 * Beneficiaries Management Page
 */

$page_title = 'Beneficiaries - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$conn = getDBConnection();
$message = '';
$message_type = '';

// Check for update success message
if (isset($_GET['updated']) && $_GET['updated'] == '1') {
    $message = 'Beneficiary updated successfully';
    $message_type = 'success';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_beneficiary'])) {
        $name = escapeString($_POST['name']);
        $contact = escapeString($_POST['contact_info'] ?? '');
        $address = escapeString($_POST['address'] ?? '');
        
        $query = "INSERT INTO beneficiaries (name, contact_info, address) VALUES ('$name', '$contact', '$address')";
        if ($conn->query($query)) {
            logBeneficiaryCreate($conn->insert_id, $name);
            $message = 'Beneficiary added successfully';
            $message_type = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
    
    if (isset($_POST['delete_beneficiary'])) {
        $id = (int)$_POST['beneficiary_id'];
        // Get beneficiary name before deleting
        $get_query = "SELECT name FROM beneficiaries WHERE id = $id";
        $get_result = $conn->query($get_query);
        $beneficiary_name = 'Unknown';
        if ($get_result && $get_result->num_rows > 0) {
            $beneficiary_name = $get_result->fetch_assoc()['name'];
        }
        
        $query = "DELETE FROM beneficiaries WHERE id = $id";
        if ($conn->query($query)) {
            logBeneficiaryDelete($id, $beneficiary_name);
            $message = 'Beneficiary deleted successfully';
            $message_type = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
}

// Pagination settings
$items_per_page = 10;
$beneficiary_page = isset($_GET['beneficiary_page']) ? max(1, (int)$_GET['beneficiary_page']) : 1;
$beneficiary_offset = ($beneficiary_page - 1) * $items_per_page;

// Get total count of beneficiaries
$beneficiary_count_query = "SELECT COUNT(*) as total FROM beneficiaries";
$beneficiary_count_result = $conn->query($beneficiary_count_query);
$beneficiary_total = 0;
if ($beneficiary_count_result) {
    $beneficiary_total = $beneficiary_count_result->fetch_assoc()['total'];
}
$beneficiary_total_pages = max(1, ceil($beneficiary_total / $items_per_page));

// Get paginated beneficiaries
$query = "SELECT * FROM beneficiaries ORDER BY name LIMIT $items_per_page OFFSET $beneficiary_offset";
$result = $conn->query($query);
$beneficiaries = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $beneficiaries[] = $row;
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
    
    .back-button:active {
        transform: scale(0.95);
    }
    
    .page-title {
        font-size: 28px;
        font-weight: bold;
        color: var(--text-primary);
        margin: 0;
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
    
    .btn-primary {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 12px 30px;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
    }
    
    .table-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .table-dark {
        background: transparent;
        color: var(--text-primary);
        width: 100%;
    }
    
    .table-dark thead th {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-tertiary);
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        padding: 15px;
        text-align: left;
    }
    
    .table-dark tbody td {
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
        padding: 15px;
    }
    
    .table-dark tbody tr:hover {
        background: var(--table-hover-bg);
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.2);
        color: #6cff8f;
        border-left: 3px solid #28a745;
    }
    
    .alert-danger {
        background: rgba(40, 167, 69, 0.2);
        color: #6cff8f;
        border-left: 3px solid #28a745;
    }
    
    .btn-danger {
        background: #dc3545;
        border: none;
        color: #ffffff;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 12px;
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .btn-danger:hover {
        background: #c82333;
    }
    
    .btn-edit {
        background: #28a745;
        border: none;
        color: #ffffff;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 12px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: background 0.3s;
        margin-right: 5px;
    }
    
    .btn-edit:hover {
        background: #218838;
        color: #ffffff;
        text-decoration: none;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
        align-items: center;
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
        <h1 class="page-title">Beneficiaries</h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-section">
    <h2 class="section-title">Add New Beneficiary</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="Enter beneficiary name">
        </div>
        <div class="form-group">
            <label class="form-label">Contact Information</label>
            <input type="text" name="contact_info" class="form-control" placeholder="Enter contact information">
        </div>
        <div class="form-group">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="3" placeholder="Enter address"></textarea>
        </div>
        <button type="submit" name="add_beneficiary" class="btn-primary">Add Beneficiary</button>
    </form>
</div>

<div class="table-section">
    <h2 class="section-title">All Beneficiaries</h2>
    <table class="table-dark">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Contact Information</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($beneficiaries)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #666;">No beneficiaries found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($beneficiaries as $ben): ?>
                    <tr>
                        <td><?php echo $ben['id']; ?></td>
                        <td><?php echo htmlspecialchars($ben['name']); ?></td>
                        <td><?php echo htmlspecialchars($ben['contact_info'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($ben['address'] ?: '-'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_beneficiary.php?id=<?php echo $ben['id']; ?>" class="btn-edit">Edit</a>
                                <button type="button" class="btn-danger" onclick="showDeleteModal(<?php echo $ben['id']; ?>, '<?php echo htmlspecialchars(addslashes($ben['name'])); ?>')">Delete</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Beneficiaries Pagination -->
    <?php if ($beneficiary_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $beneficiary_offset + 1; ?> to <?php echo min($beneficiary_offset + $items_per_page, $beneficiary_total); ?> of <?php echo $beneficiary_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                
                $url_params['beneficiary_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_page'] = max(1, $beneficiary_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_page'] = min($beneficiary_total_pages, $beneficiary_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                $url_params['beneficiary_page'] = $beneficiary_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $beneficiary_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $beneficiary_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                $start_page = max(1, $beneficiary_page - 1);
                $end_page = min($beneficiary_total_pages, $beneficiary_page + 1);
                
                if ($start_page > 1) {
                    $url_params['beneficiary_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $url_params['beneficiary_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    $active_class = $i == $beneficiary_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $beneficiary_total_pages) {
                    if ($end_page < $beneficiary_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $url_params['beneficiary_page'] = $beneficiary_total_pages;
                    $page_url = $current_url . '?' . http_build_query($url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $beneficiary_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $beneficiary_page >= $beneficiary_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $beneficiary_page >= $beneficiary_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div class="delete-modal-overlay" id="deleteModal">
    <div class="delete-modal">
        <div class="delete-modal-header">
            <div class="delete-modal-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                </svg>
            </div>
            <div class="delete-modal-title">
                <h3>Confirm Delete</h3>
                <p>Are you sure you want to delete this beneficiary?</p>
            </div>
        </div>
        <div class="delete-modal-body">
            <div class="delete-modal-warning-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="#ffc107">
                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                </svg>
            </div>
            <div class="delete-modal-warning-text">
                This action cannot be undone. The beneficiary will be permanently removed from the system.
            </div>
        </div>
        <div class="delete-modal-footer">
            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="hideDeleteModal()">Cancel</button>
            <form method="POST" id="deleteForm" style="display: inline;">
                <input type="hidden" name="beneficiary_id" id="deleteBeneficiaryId">
                <button type="submit" name="delete_beneficiary" class="delete-modal-btn delete-modal-btn-delete">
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
    function showDeleteModal(beneficiaryId, beneficiaryName) {
        document.getElementById('deleteBeneficiaryId').value = beneficiaryId;
        document.getElementById('deleteModal').classList.add('show');
    }
    
    function hideDeleteModal() {
        document.getElementById('deleteModal').classList.remove('show');
    }
    
    // Close modal when clicking outside
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideDeleteModal();
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideDeleteModal();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>



