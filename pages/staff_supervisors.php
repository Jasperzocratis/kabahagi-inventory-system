<?php
/**
 * Staff and Supervisors Management Page
 */

$page_title = 'Staff & Supervisors - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Supervisor
    if (isset($_POST['add_supervisor'])) {
        $full_name = escapeString($_POST['full_name']);
        
        if (empty($full_name)) {
            $message = 'Full name is required';
            $message_type = 'danger';
        } else {
            $query = "INSERT INTO supervisors (full_name) VALUES ('$full_name')";
            if ($conn->query($query)) {
                $message = 'Supervisor added successfully';
                $message_type = 'success';
            } else {
                $message = 'Error: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    }
    
    // Add Staff
    if (isset($_POST['add_staff'])) {
        $office_name = escapeString($_POST['office_name']);
        $full_name = escapeString($_POST['full_name']);
        
        if (empty($office_name) || empty($full_name)) {
            $message = 'Office name and full name are required';
            $message_type = 'danger';
        } else {
            $query = "INSERT INTO staff (office_name, full_name) VALUES ('$office_name', '$full_name')";
            if ($conn->query($query)) {
                $message = 'Staff added successfully';
                $message_type = 'success';
            } else {
                $message = 'Error: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    }
    
    // Delete Supervisor
    if (isset($_POST['delete_supervisor'])) {
        $id = (int)$_POST['supervisor_id'];
        $query = "UPDATE supervisors SET is_active = 0 WHERE id = $id";
        if ($conn->query($query)) {
            $message = 'Supervisor deactivated successfully';
            $message_type = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
    
    // Delete Staff
    if (isset($_POST['delete_staff'])) {
        $id = (int)$_POST['staff_id'];
        $query = "UPDATE staff SET is_active = 0 WHERE id = $id";
        if ($conn->query($query)) {
            $message = 'Staff deactivated successfully';
            $message_type = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
}

// Pagination settings
$items_per_page = 10;

// Supervisors pagination
$supervisor_page = isset($_GET['supervisor_page']) ? max(1, (int)$_GET['supervisor_page']) : 1;
$supervisor_offset = ($supervisor_page - 1) * $items_per_page;

// Get total count of supervisors
$supervisor_count_query = "SELECT COUNT(*) as total FROM supervisors WHERE is_active = 1";
$supervisor_count_result = $conn->query($supervisor_count_query);
$supervisor_total = 0;
if ($supervisor_count_result) {
    $supervisor_total = $supervisor_count_result->fetch_assoc()['total'];
}
$supervisor_total_pages = max(1, ceil($supervisor_total / $items_per_page));

// Get paginated supervisors
$supervisors_query = "SELECT * FROM supervisors WHERE is_active = 1 ORDER BY full_name LIMIT $items_per_page OFFSET $supervisor_offset";
$supervisors_result = $conn->query($supervisors_query);
$supervisors = [];
if ($supervisors_result) {
    while ($row = $supervisors_result->fetch_assoc()) {
        $supervisors[] = $row;
    }
}

// Staff pagination
$staff_page = isset($_GET['staff_page']) ? max(1, (int)$_GET['staff_page']) : 1;
$staff_offset = ($staff_page - 1) * $items_per_page;

// Get total count of staff
$staff_count_query = "SELECT COUNT(*) as total FROM staff WHERE is_active = 1";
$staff_count_result = $conn->query($staff_count_query);
$staff_total = 0;
if ($staff_count_result) {
    $staff_total = $staff_count_result->fetch_assoc()['total'];
}
$staff_total_pages = max(1, ceil($staff_total / $items_per_page));

// Get paginated staff
$staff_query = "SELECT * FROM staff WHERE is_active = 1 ORDER BY office_name, full_name LIMIT $items_per_page OFFSET $staff_offset";
$staff_result = $conn->query($staff_query);
$staff = [];
if ($staff_result) {
    while ($row = $staff_result->fetch_assoc()) {
        $staff[] = $row;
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
        max-width: 400px;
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
    
    .btn-primary:hover {
        background: #218838;
    }
    
    .table-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 30px;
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
        background: var(--bg-tertiary);
    }
    
    .btn-danger {
        background: #dc3545;
        border: none;
        color: #ffffff;
        padding: 8px 15px;
        border-radius: 5px;
        font-weight: 500;
        cursor: pointer;
        font-size: 14px;
    }
    
    .btn-danger:hover {
        background: #c82333;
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
        <h1 class="page-title">Staff & Supervisors</h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Add Supervisor Form -->
<div class="form-section">
    <h2 class="section-title">Add Supervisor</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required placeholder="Enter supervisor full name">
        </div>
        <button type="submit" name="add_supervisor" class="btn-primary">Add Supervisor</button>
    </form>
</div>

<!-- Add Staff Form -->
<div class="form-section">
    <h2 class="section-title">Add Staff</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Office Name *</label>
            <input type="text" name="office_name" class="form-control" required placeholder="Enter office name">
        </div>
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required placeholder="Enter staff full name">
        </div>
        <button type="submit" name="add_staff" class="btn-primary">Add Staff</button>
    </form>
</div>

<!-- Supervisors List -->
<div class="table-section">
    <h2 class="section-title">Supervisors</h2>
    <table class="table-dark">
        <thead>
            <tr>
                <th>Full Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($supervisors)): ?>
                <tr>
                    <td colspan="2" style="text-align: center; color: var(--text-tertiary);">No supervisors found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($supervisors as $supervisor): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($supervisor['full_name']); ?></td>
                        <td>
                            <button type="button" class="btn-danger" onclick="showDeleteSupervisorModal(<?php echo $supervisor['id']; ?>, '<?php echo htmlspecialchars(addslashes($supervisor['full_name'])); ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Supervisors Pagination -->
    <?php if ($supervisor_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $supervisor_offset + 1; ?> to <?php echo min($supervisor_offset + $items_per_page, $supervisor_total); ?> of <?php echo $supervisor_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                // Build URL with current parameters
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                // Preserve staff_page if it exists
                if (isset($_GET['staff_page'])) {
                    $url_params['staff_page'] = $_GET['staff_page'];
                }
                
                // First page
                $url_params['supervisor_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                // Previous page
                $url_params['supervisor_page'] = max(1, $supervisor_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                // Next page
                $url_params['supervisor_page'] = min($supervisor_total_pages, $supervisor_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                // Last page
                $url_params['supervisor_page'] = $supervisor_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $supervisor_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $supervisor_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                // Show page numbers (max 3 pages around current)
                $start_page = max(1, $supervisor_page - 1);
                $end_page = min($supervisor_total_pages, $supervisor_page + 1);
                
                // Preserve staff_page in all page number links
                $page_url_params = $_GET;
                if (isset($_GET['staff_page'])) {
                    $page_url_params['staff_page'] = $_GET['staff_page'];
                }
                
                if ($start_page > 1) {
                    $page_url_params['supervisor_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $page_url_params['supervisor_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    $active_class = $i == $supervisor_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $supervisor_total_pages) {
                    if ($end_page < $supervisor_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $page_url_params['supervisor_page'] = $supervisor_total_pages;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $supervisor_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $supervisor_page >= $supervisor_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $supervisor_page >= $supervisor_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Staff List -->
<div class="table-section">
    <h2 class="section-title">Staff</h2>
    <table class="table-dark">
        <thead>
            <tr>
                <th>Office Name</th>
                <th>Full Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($staff)): ?>
                <tr>
                    <td colspan="3" style="text-align: center; color: var(--text-tertiary);">No staff found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($staff as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['office_name']); ?></td>
                        <td><?php echo htmlspecialchars($s['full_name']); ?></td>
                        <td>
                            <button type="button" class="btn-danger" onclick="showDeleteStaffModal(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars(addslashes($s['full_name'])); ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Staff Pagination -->
    <?php if ($staff_total > 0): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <?php echo $staff_offset + 1; ?> to <?php echo min($staff_offset + $items_per_page, $staff_total); ?> of <?php echo $staff_total; ?> entries
            </div>
            <div class="pagination-controls">
                <?php
                // Build URL with current parameters
                $current_url = $_SERVER['PHP_SELF'];
                $url_params = $_GET;
                // Preserve supervisor_page if it exists
                if (isset($_GET['supervisor_page'])) {
                    $url_params['supervisor_page'] = $_GET['supervisor_page'];
                }
                
                // First page
                $url_params['staff_page'] = 1;
                $first_url = $current_url . '?' . http_build_query($url_params);
                
                // Previous page
                $url_params['staff_page'] = max(1, $staff_page - 1);
                $prev_url = $current_url . '?' . http_build_query($url_params);
                
                // Next page
                $url_params['staff_page'] = min($staff_total_pages, $staff_page + 1);
                $next_url = $current_url . '?' . http_build_query($url_params);
                
                // Last page
                $url_params['staff_page'] = $staff_total_pages;
                $last_url = $current_url . '?' . http_build_query($url_params);
                ?>
                
                <a href="<?php echo $first_url; ?>" class="pagination-btn <?php echo $staff_page == 1 ? 'disabled' : ''; ?>" title="First page">
                    <span class="pagination-btn-icon">«</span>
                </a>
                <a href="<?php echo $prev_url; ?>" class="pagination-btn <?php echo $staff_page == 1 ? 'disabled' : ''; ?>" title="Previous page">
                    <span class="pagination-btn-icon">&lt;</span>
                </a>
                
                <?php
                // Show page numbers (max 3 pages around current)
                $start_page = max(1, $staff_page - 1);
                $end_page = min($staff_total_pages, $staff_page + 1);
                
                // Preserve supervisor_page in all page number links
                $page_url_params = $_GET;
                if (isset($_GET['supervisor_page'])) {
                    $page_url_params['supervisor_page'] = $_GET['supervisor_page'];
                }
                
                if ($start_page > 1) {
                    $page_url_params['staff_page'] = 1;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    $page_url_params['staff_page'] = $i;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    $active_class = $i == $staff_page ? 'active' : '';
                    echo '<a href="' . $page_url . '" class="pagination-btn ' . $active_class . '">' . $i . '</a>';
                }
                
                if ($end_page < $staff_total_pages) {
                    if ($end_page < $staff_total_pages - 1) {
                        echo '<span class="pagination-btn disabled">...</span>';
                    }
                    $page_url_params['staff_page'] = $staff_total_pages;
                    $page_url = $current_url . '?' . http_build_query($page_url_params);
                    echo '<a href="' . $page_url . '" class="pagination-btn">' . $staff_total_pages . '</a>';
                }
                ?>
                
                <a href="<?php echo $next_url; ?>" class="pagination-btn <?php echo $staff_page >= $staff_total_pages ? 'disabled' : ''; ?>" title="Next page">
                    <span class="pagination-btn-icon">&gt;</span>
                </a>
                <a href="<?php echo $last_url; ?>" class="pagination-btn <?php echo $staff_page >= $staff_total_pages ? 'disabled' : ''; ?>" title="Last page">
                    <span class="pagination-btn-icon">»</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Supervisor Confirmation Modal -->
<div class="delete-modal-overlay" id="deleteSupervisorModal">
    <div class="delete-modal">
        <div class="delete-modal-header">
            <div class="delete-modal-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                </svg>
            </div>
            <div class="delete-modal-title">
                <h3>Confirm Delete</h3>
                <p>Are you sure you want to deactivate this supervisor?</p>
            </div>
        </div>
        <div class="delete-modal-body">
            <div class="delete-modal-warning-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="#ffc107">
                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                </svg>
            </div>
            <div class="delete-modal-warning-text">
                This action cannot be undone. The supervisor will be permanently removed from the system.
            </div>
        </div>
        <div class="delete-modal-footer">
            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="hideDeleteSupervisorModal()">Cancel</button>
            <form method="POST" id="deleteSupervisorForm" style="display: inline;">
                <input type="hidden" name="supervisor_id" id="deleteSupervisorId">
                <button type="submit" name="delete_supervisor" class="delete-modal-btn delete-modal-btn-delete">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                    </svg>
                    Delete
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Delete Staff Confirmation Modal -->
<div class="delete-modal-overlay" id="deleteStaffModal">
    <div class="delete-modal">
        <div class="delete-modal-header">
            <div class="delete-modal-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                </svg>
            </div>
            <div class="delete-modal-title">
                <h3>Confirm Delete</h3>
                <p>Are you sure you want to deactivate this staff?</p>
            </div>
        </div>
        <div class="delete-modal-body">
            <div class="delete-modal-warning-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="#ffc107">
                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                </svg>
            </div>
            <div class="delete-modal-warning-text">
                This action cannot be undone. The staff will be permanently removed from the system.
            </div>
        </div>
        <div class="delete-modal-footer">
            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="hideDeleteStaffModal()">Cancel</button>
            <form method="POST" id="deleteStaffForm" style="display: inline;">
                <input type="hidden" name="staff_id" id="deleteStaffId">
                <button type="submit" name="delete_staff" class="delete-modal-btn delete-modal-btn-delete">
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
    function showDeleteSupervisorModal(supervisorId, supervisorName) {
        document.getElementById('deleteSupervisorId').value = supervisorId;
        document.getElementById('deleteSupervisorModal').classList.add('show');
    }
    
    function hideDeleteSupervisorModal() {
        document.getElementById('deleteSupervisorModal').classList.remove('show');
    }
    
    function showDeleteStaffModal(staffId, staffName) {
        document.getElementById('deleteStaffId').value = staffId;
        document.getElementById('deleteStaffModal').classList.add('show');
    }
    
    function hideDeleteStaffModal() {
        document.getElementById('deleteStaffModal').classList.remove('show');
    }
    
    // Close modals when clicking outside
    document.getElementById('deleteSupervisorModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideDeleteSupervisorModal();
        }
    });
    
    document.getElementById('deleteStaffModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideDeleteStaffModal();
        }
    });
    
    // Close modals on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideDeleteSupervisorModal();
            hideDeleteStaffModal();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

