<?php
/**
 * Settings Page
 */

$page_title = 'Settings - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$current_user = getCurrentUser();
$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $message = 'New passwords do not match';
        $message_type = 'danger';
    } else {
        require_once __DIR__ . '/../includes/functions.php';
        $result = changePassword($current_user['id'], $old_password, $new_password);
        $message = $result['message'];
        $message_type = $result['success'] ? 'success' : 'danger';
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
    
    .settings-section {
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
    
    .user-info {
        background: var(--bg-primary);
        padding: 20px;
        border-radius: 5px;
        margin-bottom: 20px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .info-row {
        display: flex;
        padding: 10px 0;
        border-bottom: 1px solid var(--border-color);
    }
    
    .info-row:last-child {
        border-bottom: none;
    }
    
    .info-label {
        color: var(--text-tertiary);
        width: 150px;
    }
    
    .info-value {
        color: var(--text-primary);
        font-weight: 500;
    }
</style>

<div class="page-header">
    <div class="page-header-top">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <h1 class="page-title">Settings</h1>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="settings-section">
    <h2 class="section-title">User Information</h2>
    <div class="user-info">
        <div class="info-row">
            <div class="info-label">Username:</div>
            <div class="info-value"><?php echo htmlspecialchars($current_user['username']); ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Full Name:</div>
            <div class="info-value"><?php echo htmlspecialchars($current_user['full_name']); ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Role:</div>
            <div class="info-value"><?php echo htmlspecialchars(ucfirst($current_user['role'])); ?></div>
        </div>
    </div>
</div>

<div class="settings-section">
    <h2 class="section-title">Change Password</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Current Password *</label>
            <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">New Password *</label>
            <input type="password" name="new_password" class="form-control" required minlength="6">
        </div>
        <div class="form-group">
            <label class="form-label">Confirm New Password *</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
        </div>
        <button type="submit" name="change_password" class="btn-primary">Change Password</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>



