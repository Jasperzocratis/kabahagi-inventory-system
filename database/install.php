<?php
/**
 * Database Installation Script
 * Run this file once to set up the database
 * Access via: http://localhost/kabahagi-system/database/install.php
 */

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'kabahagi_system';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Installation - Kabahagi System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        .success {
            color: #28a745;
            background: #d4edda;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            color: #28a745;
            background: #d4edda;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .info {
            color: #0c5460;
            background: #d1ecf1;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #0056b3;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Kabahagi System - Database Installation</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
            // Read SQL file
            $sql_file = __DIR__ . '/schema.sql';
            
            if (!file_exists($sql_file)) {
                echo '<div class="error">Error: schema.sql file not found!</div>';
            } else {
                $sql = file_get_contents($sql_file);
                
                // Connect to MySQL (without database)
                $conn = new mysqli($db_host, $db_user, $db_pass);
                
                if ($conn->connect_error) {
                    echo '<div class="error">Connection failed: ' . $conn->connect_error . '</div>';
                } else {
                    // Execute SQL queries
                    $queries = explode(';', $sql);
                    $success = true;
                    $errors = [];
                    
                    foreach ($queries as $query) {
                        $query = trim($query);
                        if (!empty($query)) {
                            if (!$conn->multi_query($query)) {
                                $errors[] = $conn->error;
                                $success = false;
                            }
                            
                            // Clear results
                            while ($conn->next_result()) {
                                if ($result = $conn->store_result()) {
                                    $result->free();
                                }
                            }
                        }
                    }
                    
                    if ($success) {
                        echo '<div class="success">';
                        echo '<h2>✓ Database installed successfully!</h2>';
                        echo '<p>The following tables have been created:</p>';
                        echo '<ul>';
                        echo '<li>items</li>';
                        echo '<li>consumable_transactions</li>';
                        echo '<li>reusable_transactions</li>';
                        echo '<li>beneficiaries</li>';
                        echo '<li>users</li>';
                        echo '</ul>';
                        echo '<p>Default items and users have been inserted.</p>';
                        echo '</div>';
                        
                        echo '<div class="info">';
                        echo '<p><strong>Next Steps:</strong></p>';
                        echo '<ol>';
                        echo '<li>Delete or protect this install.php file for security</li>';
                        echo '<li>Visit <a href="../index.php">index.php</a> to start using the system</li>';
                        echo '</ol>';
                        echo '</div>';
                    } else {
                        echo '<div class="error">';
                        echo '<h2>✗ Installation completed with errors:</h2>';
                        echo '<pre>' . implode("\n", $errors) . '</pre>';
                        echo '</div>';
                    }
                    
                    $conn->close();
                }
            }
        } else {
            ?>
            <div class="info">
                <p><strong>Database Configuration:</strong></p>
                <ul>
                    <li>Host: <?php echo $db_host; ?></li>
                    <li>User: <?php echo $db_user; ?></li>
                    <li>Database: <?php echo $db_name; ?></li>
                </ul>
                <p>Make sure MySQL is running in XAMPP before proceeding.</p>
            </div>
            
            <form method="POST">
                <p>Click the button below to install the database:</p>
                <button type="submit" name="install">Install Database</button>
            </form>
            
            <div class="info" style="margin-top: 20px;">
                <p><strong>Manual Installation:</strong></p>
                <p>Alternatively, you can import <code>schema.sql</code> manually using phpMyAdmin:</p>
                <ol>
                    <li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>
                    <li>Click on "SQL" tab</li>
                    <li>Copy and paste the contents of <code>database/schema.sql</code></li>
                    <li>Click "Go" to execute</li>
                </ol>
            </div>
            <?php
        }
        ?>
    </div>
</body>
</html>



