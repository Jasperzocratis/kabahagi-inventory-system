<?php
/**
 * Add Account Page
 * Only administrators can create new user accounts.
 */

$page_title = 'Add Account - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/db.php';

$conn = getDBConnection();

$message = '';
$message_type = '';

// Ensure account type has a default value for initial load
$account_type = $account_type ?? 'staff';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_account'])) {
    $username  = trim($_POST['username'] ?? '');
    $password  = (string)($_POST['password'] ?? '');
    $confirm   = (string)($_POST['confirm_password'] ?? '');
    $account_type = $_POST['account_type'] ?? 'staff';

    if ($username === '' || $password === '' || $confirm === '') {
        $message = 'All required fields must be filled out.';
        $message_type = 'danger';
    } elseif ($password !== $confirm) {
        $message = 'Password and Confirm Password do not match.';
        $message_type = 'danger';
    } else {
        // Map visual account types to internal roles
        // admin -> Administrator
        // supervisor -> Supply Officer
        // staff -> Standard User
        $allowed_roles = ['admin', 'supervisor', 'staff'];
        if (!in_array($account_type, $allowed_roles, true)) {
            $account_type = 'staff';
        }

        $username_esc = escapeString($username);
        // Since the UI does not ask for full name, we store the username as full_name as well.
        $full_name_esc = $username_esc;

        // Check for duplicate username
        $check = $conn->query("SELECT id FROM users WHERE username = '{$username_esc}' LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $message = 'That username is already taken. Please choose another.';
            $message_type = 'danger';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $hash_esc = escapeString($hash);

            $insert_sql = "
                INSERT INTO users (username, password, full_name, role, is_active, created_at, updated_at)
                VALUES ('{$username_esc}', '{$hash_esc}', '{$full_name_esc}', '{$account_type}', 1, NOW(), NOW())
            ";

            if ($conn->query($insert_sql)) {
                $message = 'Account created successfully.';
                $message_type = 'success';

                // Clear form values after success
                $username = '';
                $account_type = 'staff';
            } else {
                $message = 'Error creating account: ' . $conn->error;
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

    .account-type-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .account-type-card {
        border-radius: 10px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        padding: 14px 12px;
        cursor: pointer;
        transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }

    .account-type-card.selected {
        border-color: #28a745;
        box-shadow: 0 0 0 1px rgba(40, 167, 69, 0.3);
        background: rgba(40, 167, 69, 0.08);
    }

    .account-type-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }

    .account-type-name {
        font-weight: 600;
        font-size: 14px;
        color: var(--text-primary);
    }

    .account-type-tag {
        font-size: 11px;
        padding: 2px 7px;
        border-radius: 999px;
        background: rgba(40, 167, 69, 0.15);
        color: #28a745;
        font-weight: 600;
        text-transform: uppercase;
    }

    .account-type-desc {
        font-size: 12px;
        color: var(--text-tertiary);
        margin-bottom: 6px;
    }

    .account-type-list {
        padding-left: 17px;
        margin: 0;
        font-size: 11px;
        color: var(--text-secondary);
    }

    .account-type-list li {
        margin-bottom: 2px;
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

    .avatar-box {
        border-radius: 10px;
        border: 1px dashed var(--border-color);
        background: var(--bg-primary);
        padding: 22px 16px;
        text-align: center;
        color: var(--text-tertiary);
        font-size: 13px;
    }

    .avatar-circle {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        margin: 0 auto 8px;
        background: rgba(40, 167, 69, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #28a745;
        font-size: 28px;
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
        .account-type-grid {
            grid-template-columns: 1fr;
        }
        .form-grid-2,
        .password-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="add-account-page">
    <div class="add-account-hero">
        <div class="add-account-hero-left">
            <div class="add-account-hero-icon">➕</div>
            <div>
                <h1>Add New Account</h1>
                <p>Create a new user account for the Kabahagi system</p>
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
            <div class="password-grid">
                <div class="form-field">
                    <label class="form-label">Username *</label>
                    <input
                        type="text"
                        name="username"
                        class="form-input"
                        value="<?php echo htmlspecialchars($username ?? ''); ?>"
                        placeholder="Enter username"
                        required
                    >
                </div>
                <div class="form-field">
                    <label class="form-label">Password *</label>
                    <input
                        type="password"
                        name="password"
                        class="form-input"
                        placeholder="Enter password"
                        required
                    >
                </div>
                <div class="form-field">
                    <label class="form-label">Confirm Password *</label>
                    <input
                        type="password"
                        name="confirm_password"
                        class="form-input"
                        placeholder="Confirm password"
                        required
                    >
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="history.back()">Cancel</button>
                <button type="submit" name="create_account" class="btn-primary">Create Account</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>


