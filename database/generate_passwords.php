<?php
/**
 * Password Hash Generator
 * Run this file to generate password hashes for the default users
 * Access via: http://localhost/kabahagi-system/database/generate_passwords.php
 */

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator - Kabahagi System</title>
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
        .password-item {
            background: #f8f9fa;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
        .password-item strong {
            color: #333;
        }
        code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Password Hash Generator</h1>
        
        <div class="info">
            <p><strong>Default Passwords:</strong></p>
            <ul>
                <li>admin: <code>admin123</code></li>
                <li>supervisor: <code>supervisor123</code></li>
                <li>staff: <code>staff123</code></li>
            </ul>
        </div>

        <h2>Generated Password Hashes:</h2>
        
        <?php
        $passwords = [
            'admin' => 'admin123',
            'supervisor' => 'supervisor123',
            'staff' => 'staff123'
        ];

        foreach ($passwords as $username => $password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            echo '<div class="password-item">';
            echo '<strong>Username:</strong> ' . htmlspecialchars($username) . '<br>';
            echo '<strong>Password:</strong> <code>' . htmlspecialchars($password) . '</code><br>';
            echo '<strong>Hash:</strong> <code>' . htmlspecialchars($hash) . '</code>';
            echo '</div>';
        }
        ?>

        <div class="info">
            <p><strong>SQL Update Statement:</strong></p>
            <p>Copy and paste this into phpMyAdmin SQL tab to update passwords:</p>
            <pre style="background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;">
UPDATE users SET password = '<?php echo password_hash('admin123', PASSWORD_DEFAULT); ?>' WHERE username = 'admin';
UPDATE users SET password = '<?php echo password_hash('supervisor123', PASSWORD_DEFAULT); ?>' WHERE username = 'supervisor';
UPDATE users SET password = '<?php echo password_hash('staff123', PASSWORD_DEFAULT); ?>' WHERE username = 'staff';
            </pre>
        </div>
    </div>
</body>
</html>











