<?php
/**
 * Login Page
 * Kabahagi System
 */

require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $result = login($username, $password);
        
        if ($result['success']) {
            header('Location: index.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Sign In - Kabahagi Inventory System</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root{
            --kb-purple: #28a745;   /* theme primary (green) */
            --kb-purple-2: #34c759; /* theme accent (lighter green) */
            --kb-bg: #f5f6fb;
            --kb-text: #5f5f6a;
            --kb-muted: #9a9aa6;
            --kb-input: #efeff4;
            --kb-card: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: radial-gradient(1200px 800px at 20% 20%, #ffffff 0%, var(--kb-bg) 55%, #eef0fb 100%);
        }
        
        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
        }
        
        @media (max-width: 575px) {
            body {
                padding: 12px;
            }
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: var(--kb-card);
            border-radius: 10px;
            padding: 36px 34px 26px;
            box-shadow: 0 14px 45px rgba(20, 18, 38, 0.12);
            border: 1px solid rgba(20, 18, 38, 0.06);
        }
        
        @media (max-width: 768px) {
            .login-container {
                padding: 30px 28px 22px;
            }
        }
        
        @media (max-width: 575px) {
            .login-container {
                padding: 24px 20px 18px;
                border-radius: 8px;
            }
        }

        .login-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .user-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(180deg, var(--kb-purple-2), var(--kb-purple));
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 18px rgba(123, 45, 136, 0.25);
        }

        .user-icon svg {
            width: 28px;
            height: 28px;
            fill: #ffffff;
            opacity: 0.95;
        }

        .headline {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: var(--kb-purple);
        }
        
        @media (max-width: 575px) {
            .headline {
                font-size: 16px;
            }
            
            .user-icon {
                width: 56px;
                height: 56px;
            }
            
            .user-icon svg {
                width: 24px;
                height: 24px;
            }
        }

        .form-group { margin-bottom: 14px; }

        .form-control {
            width: 100%;
            border: 1px solid transparent;
            background: var(--kb-input);
            border-radius: 4px;
            padding: 12px 14px;
            font-size: 14px;
            color: #2c2c35;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        .form-control::placeholder { color: var(--kb-muted); }

        .form-control:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.18);
            background: #fbfbfe;
        }

        .password-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-group .form-control {
            padding-right: 42px;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            border: none;
            background: transparent;
            padding: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--kb-muted);
        }

        .toggle-password svg {
            width: 18px;
            height: 18px;
        }

        .btn-signin {
            width: 100%;
            padding: 12px 14px;
            border: 0;
            border-radius: 4px;
            background: var(--kb-purple);
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.15s ease, background 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 10px 18px rgba(123, 45, 136, 0.18);
        }

        .btn-signin:hover {
            background: #000000;
            transform: translateY(-1px);
        }

        .btn-signin:active { transform: translateY(0); }

        .alert {
            border-radius: 6px;
            padding: 10px 12px;
            margin: 0 0 14px;
            border: 1px solid rgba(123, 45, 136, 0.15);
            background: rgba(123, 45, 136, 0.07);
            color: #4a2452;
            font-size: 13px;
        }

        .alert-danger {
            border-color: rgba(220, 53, 69, 0.18);
            background: rgba(220, 53, 69, 0.08);
            color: #8a1f2c;
        }

        .alert-success {
            border-color: rgba(25, 135, 84, 0.18);
            background: rgba(25, 135, 84, 0.08);
            color: #0f5132;
        }

        .default-credentials {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed rgba(20, 18, 38, 0.12);
            color: var(--kb-text);
        }

        .default-credentials h6 {
            margin: 0 0 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #3b3b45;
        }

        .default-credentials p {
            margin: 4px 0;
            font-size: 12px;
            color: var(--kb-text);
        }

        .default-credentials code {
            background: rgba(123, 45, 136, 0.10);
            color: #5a1f65;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
        }

        .default-credentials .warning {
            margin-top: 8px;
            font-size: 11px;
            color: var(--kb-muted);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="user-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
                    <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.34 0-10 1.67-10 5v3h20v-3c0-3.33-6.66-5-10-5z"></path>
                </svg>
            </div>
            <h1 class="headline">Kabahagi Inventory</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <input 
                    type="text" 
                    class="form-control" 
                    id="username" 
                    name="username" 
                    placeholder="Username"
                    required
                    autofocus
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                >
            </div>

            <div class="form-group password-group">
                <input 
                    type="password" 
                    class="form-control" 
                    id="password" 
                    name="password" 
                    placeholder="Password"
                    required
                >
                <button type="button" class="toggle-password" id="togglePassword" aria-label="Toggle password visibility">
                    <svg id="eyeIcon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M12 5C7 5 2.73 8.11 1 12c1.73 3.89 6 7 11 7s9.27-3.11 11-7c-1.73-3.89-6-7-11-7zm0 11c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4zm0-6a2 2 0 100 4 2 2 0 000-4z"></path>
                    </svg>
                </button>
            </div>

            <button type="submit" name="login" class="btn-signin">
                Login
            </button>
        </form>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var passwordInput = document.getElementById('password');
            var toggleBtn = document.getElementById('togglePassword');
            var eyeIcon = document.getElementById('eyeIcon');

            if (!passwordInput || !toggleBtn || !eyeIcon) return;

            toggleBtn.addEventListener('click', function () {
                var isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

                // swap to a simple "eye-off" style path when visible
                if (isPassword) {
                    eyeIcon.setAttribute('d', '');
                }
            });
        })();
    </script>
</body>
</html>

