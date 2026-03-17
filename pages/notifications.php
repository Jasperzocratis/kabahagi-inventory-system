<?php
/**
 * Notifications Page
 * View all system notifications
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notifications.php';

$conn = getDBConnection();
$message = '';
$message_type = '';

// Handle actions BEFORE layout.php to allow redirects
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all_read'])) {
        if (markAllNotificationsRead()) {
            // Redirect to refresh the page and update badge
            header('Location: notifications.php?marked_read=1');
            exit();
        } else {
            $message = 'Error marking notifications as read';
            $message_type = 'danger';
        }
    }
    
    if (isset($_POST['delete_selected'])) {
        $selected_ids = isset($_POST['selected_notifications']) ? $_POST['selected_notifications'] : [];
        if (!empty($selected_ids)) {
            if (deleteNotifications($selected_ids)) {
                header('Location: notifications.php?deleted=1');
                exit();
            } else {
                $message = 'Error deleting notifications';
                $message_type = 'danger';
            }
        } else {
            $message = 'Please select notifications to delete';
            $message_type = 'danger';
        }
    }
    
    if (isset($_POST['delete_notification'])) {
        $notification_id = (int)$_POST['notification_id'];
        if (deleteNotification($notification_id)) {
            header('Location: notifications.php?deleted=1');
            exit();
        } else {
            $message = 'Error deleting notification';
            $message_type = 'danger';
        }
    }
}

// Check for success messages
if (isset($_GET['marked_read']) && $_GET['marked_read'] == '1') {
    $message = 'All notifications marked as read';
    $message_type = 'success';
}

if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = 'Notification(s) deleted successfully';
    $message_type = 'success';
}

// Now include layout.php AFTER all redirect logic
$page_title = 'Notifications - Kabahagi Inventory System';
require_once __DIR__ . '/../includes/layout.php';

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Get notifications
$notifications = getAllNotifications(null, 0, $filter);

// Get statistics
$stats = getNotificationStats();

// Helper function to get time ago
function getTimeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}

// Helper function to get priority color
function getPriorityColor($priority) {
    switch ($priority) {
        case 'high':
            return '#dc3545';
        case 'medium':
            return '#ffc107';
        case 'low':
            return '#28a745';
        default:
            return '#6c757d';
    }
}

// Helper function to get notification icon background
function getNotificationIconBg($action, $priority) {
    if ($priority === 'high' || $action === 'delete') {
        return 'rgba(220, 53, 69, 0.1)';
    }
    return 'rgba(40, 167, 69, 0.1)';
}
?>
<style>
    .notifications-banner {
        background: #28a745;
        border-radius: 8px;
        padding: 30px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #ffffff;
    }
    
    .notifications-banner-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .back-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        background: transparent;
        color: #ffffff;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 18px;
        text-decoration: none;
        flex-shrink: 0;
    }
    
    .back-button:hover {
        background: #ffffff;
        color: #28a745;
        transform: scale(1.05);
    }
    
    .back-button:active {
        transform: scale(0.95);
    }
    
    .notifications-banner-icon {
        font-size: 32px;
    }
    
    .notifications-banner-content h1 {
        font-size: 28px;
        font-weight: 600;
        margin: 0 0 5px 0;
        color: #ffffff;
    }
    
    .notifications-banner-content p {
        font-size: 14px;
        margin: 0;
        opacity: 0.9;
    }
    
    .notifications-banner-actions {
        display: flex;
        gap: 10px;
    }
    
    .btn-banner {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 5px;
        font-weight: 500;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background 0.3s;
    }
    
    .btn-banner:hover {
        background: rgba(255, 255, 255, 0.3);
        color: #ffffff;
    }
    
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        border: 1px solid var(--border-color);
        position: relative;
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .stat-label {
        font-size: 14px;
        color: var(--text-secondary);
        margin-bottom: 10px;
    }
    
    .stat-value {
        font-size: 36px;
        font-weight: bold;
        color: var(--text-primary);
    }
    
    .stat-value.unread {
        color: #dc3545;
    }
    
    .stat-icon {
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 32px;
        opacity: 0.2;
    }
    
    .stat-icon.blue {
        color: #0d6efd;
    }
    
    .stat-icon.red {
        color: #dc3545;
    }
    
    .stat-icon.green {
        color: #28a745;
    }
    
    .notifications-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .section-title {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
    }
    
    .section-subtitle {
        font-size: 14px;
        color: var(--text-tertiary);
        margin-top: 5px;
    }
    
    .notification-item {
        background: var(--card-bg);
        border: 1px solid #0d6efd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 15px;
        display: flex;
        gap: 15px;
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .notification-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }
    
    .notification-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
    }
    
    .priority-badge {
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        color: #ffffff;
    }
    
    .priority-badge.high {
        background: #dc3545;
    }
    
    .priority-badge.medium {
        background: #ffc107;
        color: #000000;
    }
    
    .priority-badge.low {
        background: #28a745;
    }
    
    .notification-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0d6efd;
    }
    
    .notification-message {
        font-size: 14px;
        color: var(--text-secondary);
        margin-bottom: 10px;
    }
    
    .notification-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        font-size: 13px;
        color: var(--text-tertiary);
    }
    
    .notification-meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .notification-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
    }
    
    .notification-time {
        font-size: 13px;
        color: var(--text-tertiary);
    }
    
    .notification-checkbox {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }
    
    .btn-delete {
        background: transparent;
        border: none;
        color: #dc3545;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 14px;
        padding: 5px 10px;
        border-radius: 4px;
        transition: background 0.3s;
    }
    
    .btn-delete:hover {
        background: rgba(220, 53, 69, 0.1);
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
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Banner -->
<div class="notifications-banner">
    <div class="notifications-banner-left">
        <a href="javascript:history.back()" class="back-button" title="Go back">←</a>
        <div class="notifications-banner-icon">🔔</div>
        <div class="notifications-banner-content">
            <h1>All Notifications</h1>
            <p>Track all system activities and user actions</p>
        </div>
    </div>
    <div class="notifications-banner-actions">
        <form method="POST" style="display: inline;">
            <button type="submit" name="mark_all_read" class="btn-banner">
                <span>✓</span>
                <span>Mark All Read</span>
            </button>
        </form>
        <form method="POST" id="deleteSelectedForm" style="display: inline;">
            <input type="hidden" name="selected_notifications" id="selectedNotificationsInput" value="">
            <button type="submit" name="delete_selected" class="btn-banner" onclick="return confirmDeleteSelected()">
                <span>🗑️</span>
                <span>Delete Selected</span>
            </button>
        </form>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-cards">
    <div class="stat-card">
        <div class="stat-label">Total Notifications</div>
        <div class="stat-value"><?php echo $stats['total']; ?></div>
        <div class="stat-icon blue">🔔</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Unread</div>
        <div class="stat-value unread"><?php echo $stats['unread']; ?></div>
        <div class="stat-icon red">✉️</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Today</div>
        <div class="stat-value"><?php echo $stats['today']; ?></div>
        <div class="stat-icon green">📅</div>
    </div>
</div>

<!-- Notifications List -->
<div class="notifications-section">
    <div class="section-header">
        <div>
            <h2 class="section-title">Notification List</h2>
            <p class="section-subtitle"><?php echo $stats['total']; ?> notifications total</p>
        </div>
    </div>
    
    <?php if (empty($notifications)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-tertiary);">
            <div style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;">🔕</div>
            <div>No notifications found</div>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $notification): ?>
            <div class="notification-item">
                <div class="notification-icon" style="background: <?php echo getNotificationIconBg($notification['action'], $notification['priority']); ?>;">
                    🔔
                </div>
                <div class="notification-content">
                    <div class="notification-header">
                        <h3 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h3>
                        <?php if ($notification['priority']): ?>
                            <span class="priority-badge <?php echo $notification['priority']; ?>">
                                <?php echo htmlspecialchars($notification['priority']); ?>
                            </span>
                        <?php endif; ?>
                        <div class="notification-dot"></div>
                    </div>
                    <div class="notification-message">
                        <?php echo htmlspecialchars($notification['message']); ?>
                    </div>
                    <div class="notification-meta">
                        <?php if ($notification['entity_name']): ?>
                            <div class="notification-meta-item">
                                <span>📦</span>
                                <span>Item: <?php echo htmlspecialchars($notification['entity_name']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($notification['created_by_name']): ?>
                            <div class="notification-meta-item">
                                <span>👤</span>
                                <span><?php echo htmlspecialchars($notification['created_by_name']); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="notification-meta-item">
                            <span>🕐</span>
                            <span><?php echo date('d-m-Y \a\t h:i A', strtotime($notification['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                <div class="notification-actions">
                    <div class="notification-time">
                        <?php echo getTimeAgo($notification['created_at']); ?>
                    </div>
                    <input type="checkbox" class="notification-checkbox" value="<?php echo $notification['id']; ?>" onchange="updateSelectedNotifications()">
                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this notification?')">
                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                        <button type="submit" name="delete_notification" class="btn-delete">
                            <span>🗑️</span>
                            <span>Delete</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
    function updateSelectedNotifications() {
        const checkboxes = document.querySelectorAll('.notification-checkbox:checked');
        const selectedIds = Array.from(checkboxes).map(cb => cb.value);
        document.getElementById('selectedNotificationsInput').value = selectedIds.join(',');
    }
    
    function confirmDeleteSelected() {
        const selectedIds = document.getElementById('selectedNotificationsInput').value;
        if (!selectedIds) {
            alert('Please select notifications to delete');
            return false;
        }
        return confirm('Are you sure you want to delete the selected notifications?');
    }
    
    // Refresh notification badge in header after page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Check if loadNotifications function exists (from layout.php)
        if (typeof loadNotifications === 'function') {
            loadNotifications();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

