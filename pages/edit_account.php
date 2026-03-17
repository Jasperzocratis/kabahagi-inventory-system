<?php
/**
 * Edit Account Page
 * Edit existing user accounts.
 */

$page_title = 'Edit Account - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

$message = '';
$message_type = '';

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get user data
$user = null;
if ($user_id > 0) {
    $user_query = "SELECT id, username, full_name, role, is_active FROM users WHERE id = $user_id LIMIT 1";
    $user_result = $conn->query($user_query);
    if ($user_result && $user_result->num_rows > 0) {
        $user = $user_result->fetch_assoc();
    }
}

if (!$user) {
    header('Location: accounts.php');
    exit();
}

$username = $user['username'];
$full_name = $user['full_name'];
$account_type = $user['role'];
$is_active = $user['is_active'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_account'])) {
    $username  = trim($_POST['username'] ?? '');
    $password  = (string)($_POST['password'] ?? '');
    $confirm   = (string)($_POST['confirm_password'] ?? '');
    $account_type = $_POST['account_type'] ?? 'staff';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($username === '') {
        $message = 'Username is required.';
        $message_type = 'danger';
    } elseif ($password !== '' && $password !== $confirm) {
        $message = 'Password and Confirm Password do not match.';
        $message_type = 'danger';
    } else {
        // Map visual account types to internal roles
        $allowed_roles = ['admin', 'supervisor', 'staff'];
        if (!in_array($account_type, $allowed_roles, true)) {
            $account_type = 'staff';
        }

        $username_esc = escapeString($username);
        $full_name_esc = escapeString($username); // Use username as full_name

        // Check for duplicate username (excluding current user)
        $check = $conn->query("SELECT id FROM users WHERE username = '{$username_esc}' AND id != $user_id LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $message = 'That username is already taken. Please choose another.';
            $message_type = 'danger';
        } else {
            // Update account
            if ($password !== '') {
                // Update with password
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $hash_esc = escapeString($hash);
                $update_sql = "
                    UPDATE users 
                    SET username = '{$username_esc}', 
                        password = '{$hash_esc}', 
                        full_name = '{$full_name_esc}', 
                        role = '{$account_type}', 
                        is_active = $is_active,
                        updated_at = NOW()
                    WHERE id = $user_id
                ";
            } else {
                // Update without password
                $update_sql = "
                    UPDATE users 
                    SET username = '{$username_esc}', 
                        full_name = '{$full_name_esc}', 
                        role = '{$account_type}', 
                        is_active = $is_active,
                        updated_at = NOW()
                    WHERE id = $user_id
                ";
            }

            if ($conn->query($update_sql)) {
                $message = 'Account updated successfully.';
                $message_type = 'success';
                // Refresh user data
                $user_query = "SELECT id, username, full_name, role, is_active FROM users WHERE id = $user_id LIMIT 1";
                $user_result = $conn->query($user_query);
                if ($user_result && $user_result->num_rows > 0) {
                    $user = $user_result->fetch_assoc();
                    $username = $user['username'];
                    $full_name = $user['full_name'];
                    $account_type = $user['role'];
                    $is_active = $user['is_active'];
                }
            } else {
                $message = 'Error updating account: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    }
}
?>

<style>
    .add-account-page {
        max-width: 1200px;
    }

    .add-account-hero {
        background: #0ea64c;
        border-radius: 10px;
        padding: 18px 22px;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
    }

    .add-account-hero-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .add-account-hero-icon {
        width: 42px;
        height: 42px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .add-account-hero h1 {
        font-size: 22px;
        margin: 0;
        font-weight: 700;
    }

    .add-account-hero p {
        margin: 2px 0 0;
        opacity: 0.9;
        font-size: 13px;
    }

    .card-section {
        background: var(--card-bg);
        border-radius: 10px;
        border: 1px solid var(--border-color);
        padding: 18px 18px 20px;
        margin-bottom: 16px;
    }

    .card-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .card-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        font-size: 15px;
        color: var(--text-primary);
    }

    .card-section-title-badge {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #28a745;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 20px;
    }

    .form-field {
        margin-bottom: 10px;
    }

    .form-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
        color: var(--text-secondary);
    }

    .form-input {
        width: 100%;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        color: var(--text-primary);
        padding: 10px 12px;
        font-size: 14px;
        outline: none;
        transition: border-color 0.2s;
    }

    .form-input:focus {
        border-color: #28a745;
    }

    .password-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 20px;
    }

    .form-checkbox {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-checkbox input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }

    .form-actions {
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .btn-secondary {
        border-radius: 999px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        color: var(--text-secondary);
        padding: 9px 18px;
        font-size: 13px;
        cursor: pointer;
    }

    .btn-primary {
        border-radius: 999px;
        border: none;
        background: #28a745;
        color: #ffffff;
        padding: 9px 20px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .alert {
        padding: 12px 14px;
        border-radius: 8px;
        margin-bottom: 14px;
        border-left: 4px solid transparent;
        font-size: 13px;
    }

    .alert-success {
        background: rgba(40, 167, 69, 0.15);
        border-left-color: #28a745;
        color: var(--text-primary);
    }

    .alert-danger {
        background: rgba(220, 53, 69, 0.18);
        border-left-color: #dc3545;
        color: var(--text-primary);
    }

    @media (max-width: 900px) {
        .form-grid-2,
        .password-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="add-account-page">
    <div class="add-account-hero">
        <div class="add-account-hero-left">
            <div class="add-account-hero-icon">✏️</div>
            <div>
                <h1>Edit Account</h1>
                <p>Update user account information</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <!-- Basic Information -->
        <div class="card-section">
            <div class="card-section-header">
                <div class="card-section-title">
                    <span>Account Credentials</span>
                </div>
            </div>
            <div class="form-field" style="max-width: 260px;">
                <label class="form-label">Account Type *</label>
                <select name="account_type" class="form-input" required>
                    <option value="staff" <?php echo ($account_type === 'staff') ? 'selected' : ''; ?>>Staff</option>
                    <option value="supervisor" <?php echo ($account_type === 'supervisor') ? 'selected' : ''; ?>>Supervisor</option>
                    <option value="admin" <?php echo ($account_type === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label">Username *</label>
                <input
                    type="text"
                    name="username"
                    class="form-input"
                    value="<?php echo htmlspecialchars($username); ?>"
                    placeholder="Enter username"
                    required
                >
            </div>
            <div class="password-grid">
                <div class="form-field">
                    <label class="form-label">Password (leave blank to keep current)</label>
                    <input
                        type="password"
                        name="password"
                        class="form-input"
                        placeholder="Enter new password"
                    >
                </div>
                <div class="form-field">
                    <label class="form-label">Confirm Password</label>
                    <input
                        type="password"
                        name="confirm_password"
                        class="form-input"
                        placeholder="Confirm new password"
                    >
                </div>
            </div>
            <div class="form-field">
                <div class="form-checkbox">
                    <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo $is_active ? 'checked' : ''; ?>>
                    <label for="is_active" class="form-label" style="margin: 0;">Account is active</label>
                </div>
            </div>
            <div class="form-actions">
                <a href="accounts.php" class="btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center;">Cancel</a>
                <button type="submit" name="update_account" class="btn-primary">Update Account</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

