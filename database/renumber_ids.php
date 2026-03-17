<?php
/**
 * ID Renumbering Script Executor
 * Kabahagi System
 * 
 * This script executes the renumber_ids.sql file to renumber IDs
 * in items and beneficiaries tables starting from 0, 1, 2, 3...
 * 
 * IMPORTANT: Backup your database before running this script!
 */

require_once __DIR__ . '/../includes/db.php';

// Security check - only allow execution if explicitly enabled
// Set $allow_execution = true to enable
$allow_execution = false;

if (!$allow_execution) {
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>ID Renumbering Script</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
            .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .info { background: #d1ecf1; border: 1px solid #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0; }
            code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        </style>
    </head>
    <body>
        <h1>ID Renumbering Script</h1>
        <div class="warning">
            <strong>⚠️ Security Lock Enabled</strong><br>
            This script is disabled by default for safety. To enable it:
            <ol>
                <li>Open <code>database/renumber_ids.php</code> in a text editor</li>
                <li>Change <code>$allow_execution = false;</code> to <code>$allow_execution = true;</code></li>
                <li>Refresh this page</li>
            </ol>
        </div>
        <div class="info">
            <strong>ℹ️ Alternative Method:</strong><br>
            You can also run the SQL script directly in phpMyAdmin:
            <ol>
                <li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>
                <li>Select the <code>kabahagi_system</code> database</li>
                <li>Go to the SQL tab</li>
                <li>Copy and paste the contents of <code>database/renumber_ids.sql</code></li>
                <li>Click "Go" to execute</li>
            </ol>
        </div>
        <p><strong>⚠️ IMPORTANT:</strong> Always backup your database before running this script!</p>
    </body>
    </html>
    ');
}

// Check if SQL file exists
$sql_file = __DIR__ . '/renumber_ids.sql';
if (!file_exists($sql_file)) {
    die('Error: renumber_ids.sql file not found!');
}

// Read SQL file
$sql = file_get_contents($sql_file);
if ($sql === false) {
    die('Error: Could not read SQL file!');
}

// Get database connection
$conn = getDBConnection();
if (!$conn) {
    die('Error: Could not connect to database!');
}

// Execute SQL queries
// Split by semicolon and execute each statement
$queries = array_filter(array_map('trim', explode(';', $sql)));

$success = true;
$errors = [];

foreach ($queries as $query) {
    // Skip empty queries and comments
    if (empty($query) || preg_match('/^--/', $query) || preg_match('/^\/\*/', $query)) {
        continue;
    }
    
    // Skip USE statements (already connected to database)
    if (preg_match('/^\s*USE\s+/i', $query)) {
        continue;
    }
    
    if ($conn->query($query) === false) {
        $success = false;
        $errors[] = $conn->error . ' (Query: ' . substr($query, 0, 100) . '...)';
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>ID Renumbering - Results</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; border: 1px solid #28a745; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background: #f8d7da; border: 1px solid #dc3545; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .info { background: #d1ecf1; border: 1px solid #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0; }
        ul { margin: 10px 0; padding-left: 30px; }
    </style>
</head>
<body>
    <h1>ID Renumbering Script - Execution Results</h1>
    
    <?php if ($success && empty($errors)): ?>
        <div class="success">
            <strong>✅ Success!</strong><br>
            IDs have been successfully renumbered starting from 0, 1, 2, 3...
        </div>
        <div class="info">
            <strong>Next Steps:</strong>
            <ul>
                <li>Verify the changes in your reports pages</li>
                <li>Check that all foreign key relationships are intact</li>
                <li>Set <code>$allow_execution = false;</code> in this file for security</li>
            </ul>
        </div>
    <?php else: ?>
        <div class="error">
            <strong>❌ Errors occurred during execution:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="info">
            <strong>⚠️ Important:</strong> If errors occurred, please:
            <ul>
                <li>Check your database backup</li>
                <li>Review the error messages above</li>
                <li>Try running the SQL script directly in phpMyAdmin</li>
            </ul>
        </div>
    <?php endif; ?>
    
    <p><a href="../pages/item_reports.php">View Item Reports</a> | <a href="../pages/beneficiary_reports.php">View Beneficiary Reports</a></p>
</body>
</html>

