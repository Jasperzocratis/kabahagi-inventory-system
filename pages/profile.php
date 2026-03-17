<?php
/**
 * Profile Page (Username & Password only)
 */

$page_title = 'Profile - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

requireLogin();

$current_user = getCurrentUser();
$conn = getDBConnection();

$message = '';
$message_type = '';

// Handle profile update (username/password only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $new_username = trim($_POST['username'] ?? '');
    $new_password = (string)($_POST['password'] ?? '');

    if ($new_username === '') {
        $message = 'Username is required.';
        $message_type = 'danger';
    } else {
        $user_id = (int)$current_user['id'];
        $new_username_esc = escapeString($new_username);

        // Check for duplicate username
        $check = $conn->query("SELECT id FROM users WHERE username = '{$new_username_esc}' AND id <> {$user_id} LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $message = 'That username is already taken.';
            $message_type = 'danger';
        } else {
            $updates = [];
            $updates[] = "username = '{$new_username_esc}'";

            if ($new_password !== '') {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $updates[] = "password = '" . escapeString($hash) . "'";
            }

            $update_sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = {$user_id} LIMIT 1";
            if ($conn->query($update_sql)) {
                $_SESSION['username'] = $new_username;
                $current_user['username'] = $new_username;
                $message = 'Profile updated successfully.';
                $message_type = 'success';
            } else {
                $message = 'Error updating profile: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    }
}
?>

<style>
    .profile-page {
        max-width: 1100px;
    }

    .profile-hero {
        background: linear-gradient(90deg, #0ea64c 0%, #0a7f3a 100%);
        border-radius: 12px;
        padding: 22px 24px;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
        border: 1px solid rgba(255, 255, 255, 0.12);
    }

    .profile-hero-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .profile-hero-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.18);
        font-size: 18px;
    }

    .profile-hero h1 {
        font-size: 22px;
        margin: 0;
        font-weight: 700;
    }

    .profile-hero p {
        margin: 2px 0 0;
        opacity: 0.9;
        font-size: 13px;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: 1.25fr 0.85fr;
        gap: 18px;
    }

    .profile-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        overflow: hidden;
        transition: background-color 0.3s, border-color 0.3s;
    }

    .profile-card-header {
        background: #0a7f3a;
        color: #ffffff;
        padding: 12px 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
    }

    .profile-card-body {
        padding: 16px;
    }

    .form-row {
        margin-bottom: 14px;
    }

    .form-label {
        display: block;
        color: var(--text-secondary);
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 600;
    }

    .input {
        width: 100%;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        color: var(--text-primary);
        border-radius: 10px;
        padding: 12px 14px;
        outline: none;
        transition: border-color 0.2s ease;
        font-size: 14px;
    }

    .input:focus {
        border-color: #28a745;
    }

    .hint {
        margin-top: 6px;
        font-size: 12px;
        color: var(--text-tertiary);
    }

    .btn-save {
        background: #0ea64c;
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 11px 16px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 6px 14px rgba(14, 166, 76, 0.25);
    }

    .alert {
        padding: 12px 14px;
        border-radius: 10px;
        margin: 0 0 14px;
        border-left: 4px solid transparent;
    }

    .alert-success {
        background: rgba(40, 167, 69, 0.18);
        border-left-color: #28a745;
        color: var(--text-primary);
    }

    .alert-danger {
        background: rgba(220, 53, 69, 0.18);
        border-left-color: #dc3545;
        color: var(--text-primary);
    }

    .mini-tile {
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid var(--border-color);
        background: var(--bg-primary);
        border-radius: 12px;
        padding: 14px;
        margin-top: 12px;
    }

    .mini-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(40, 167, 69, 0.15);
        color: #28a745;
        font-weight: 800;
    }

    .mini-title {
        font-size: 11px;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--text-tertiary);
        margin: 0;
    }

    .mini-value {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-primary);
        margin: 2px 0 0;
    }

    @media (max-width: 900px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="profile-page">
    <div class="profile-hero">
        <div class="profile-hero-left">
            <div class="profile-hero-icon">👤</div>
            <div>
                <h1>Profile Settings</h1>
                <p>Manage your username and password</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <div class="profile-card">
            <div class="profile-card-header">✏️ Edit Profile Information</div>
            <div class="profile-card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <label class="form-label">Username</label>
                        <input class="input" type="text" name="username" value="<?php echo htmlspecialchars($current_user['username']); ?>" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label">Password</label>
                        <input class="input" type="password" name="password" placeholder="Leave blank to keep current password">
                        <div class="hint">If you don’t want to change your password, keep this empty.</div>
                    </div>
                    <button class="btn-save" type="submit" name="save_profile">Save Changes</button>
                </form>
            </div>
        </div>

        <div class="profile-card">
            <div class="profile-card-header">ℹ️ Account Details</div>
            <div class="profile-card-body">
                <div style="display:flex; justify-content:center; padding: 10px 0 4px;">
                    <div style="width:88px;height:88px;border-radius:50%;background:rgba(40,167,69,0.12);display:flex;align-items:center;justify-content:center;border:2px solid rgba(40,167,69,0.3);">
                        <div style="width:74px;height:74px;border-radius:50%;background:#ffffff;display:flex;align-items:center;justify-content:center;font-weight:800;color:#0a7f3a;font-size:28px;">
                            <?php echo strtoupper(substr($current_user['username'], 0, 1)); ?>
                        </div>
                    </div>
                </div>

                <div class="mini-tile">
                    <div class="mini-icon">U</div>
                    <div>
                        <p class="mini-title">Username</p>
                        <p class="mini-value"><?php echo htmlspecialchars($current_user['username']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>










