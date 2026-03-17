<?php
/**
 * Edit Beneficiary Page
 */

// Include required files first (before any output)
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$conn = getDBConnection();
$message = '';
$message_type = '';
$beneficiary = null;

// Get beneficiary ID from URL
$beneficiary_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($beneficiary_id <= 0) {
    header('Location: beneficiaries.php');
    exit();
}

// Handle form submission FIRST (before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_beneficiary'])) {
    $name = escapeString($_POST['name']);
    $contact = escapeString($_POST['contact_info'] ?? '');
    $address = escapeString($_POST['address'] ?? '');
    
    if (empty($name)) {
        $message = 'Name is required';
        $message_type = 'danger';
            } else {
                // Get old values for comparison
                $old_query = "SELECT name, contact_info, address FROM beneficiaries WHERE id = $beneficiary_id";
                $old_result = $conn->query($old_query);
                $old_data = $old_result->fetch_assoc();
                $changes = [];
                if ($old_data['name'] !== $name) $changes[] = 'name';
                if ($old_data['contact_info'] !== $contact) $changes[] = 'contact info';
                if ($old_data['address'] !== $address) $changes[] = 'address';
                
                $query = "UPDATE beneficiaries SET name = '$name', contact_info = '$contact', address = '$address' WHERE id = $beneficiary_id";
                if ($conn->query($query)) {
                    logBeneficiaryUpdate($beneficiary_id, $name, $changes);
                    header('Location: beneficiaries.php?updated=1');
                    exit();
                } else {
                    $message = 'Error: ' . $conn->error;
                    $message_type = 'danger';
                }
            }
}

// Load beneficiary data
$query = "SELECT * FROM beneficiaries WHERE id = $beneficiary_id";
$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    header('Location: beneficiaries.php');
    exit();
}

$beneficiary = $result->fetch_assoc();

// Set page title and include layout AFTER all redirects are handled
$page_title = 'Edit Beneficiary - Kabahagi Inventory System';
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
        transition: background 0.3s;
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
        text-decoration: none;
        display: inline-block;
        margin-right: 10px;
        transition: background 0.3s;
    }
    
    .btn-secondary:hover {
        background: var(--bg-secondary);
        color: var(--text-primary);
        text-decoration: none;
    }
    
    .button-group {
        display: flex;
        gap: 10px;
        align-items: center;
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
        background: rgba(220, 53, 69, 0.2);
        color: #ff6b7a;
        border-left: 3px solid #dc3545;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title">Edit Beneficiary</h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($beneficiary): ?>
<div class="form-section">
    <h2 class="section-title">Update Beneficiary Information</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="Enter beneficiary name" value="<?php echo htmlspecialchars($beneficiary['name']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Contact Information</label>
            <input type="text" name="contact_info" class="form-control" placeholder="Enter contact information" value="<?php echo htmlspecialchars($beneficiary['contact_info'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="3" placeholder="Enter address"><?php echo htmlspecialchars($beneficiary['address'] ?? ''); ?></textarea>
        </div>
        <div class="button-group">
            <a href="beneficiaries.php" class="btn-secondary">Cancel</a>
            <button type="submit" name="update_beneficiary" class="btn-primary">Update Beneficiary</button>
        </div>
    </form>
</div>
<?php else: ?>
    <div class="alert alert-danger">
        Beneficiary not found.
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

