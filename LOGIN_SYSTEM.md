# Login System Documentation

## Overview

The Kabahagi System includes a complete authentication system with login, logout, and session management.

## Files Created

1. **`login.php`** - Login page with form
2. **`logout.php`** - Logout handler
3. **`includes/auth.php`** - Authentication functions and session management
4. **`index.php`** - Updated to require login (protected page)

## Database Changes

### Updated `users` Table

Added the following fields:
- `password` (VARCHAR(255)) - Hashed password using PHP's `password_hash()`
- `is_active` (TINYINT(1)) - Account status (1 = active, 0 = inactive)
- `last_login` (DATETIME) - Tracks last login time

## Default Login Credentials

| Username    | Password        | Role        | Access Level |
|-------------|-----------------|-------------|--------------|
| admin       | admin123        | admin       | Full access  |
| supervisor  | supervisor123   | supervisor  | Supervisor access |
| staff       | staff123        | staff       | Staff access |

**⚠️ IMPORTANT:** Change these default passwords immediately after first login!

## Authentication Functions

### `includes/auth.php`

**Functions Available:**

1. **`isLoggedIn()`** - Check if user is logged in
   ```php
   if (isLoggedIn()) {
       // User is logged in
   }
   ```

2. **`isAdmin()`** - Check if user is admin
   ```php
   if (isAdmin()) {
       // User is admin
   }
   ```

3. **`isSupervisor()`** - Check if user is supervisor or admin
   ```php
   if (isSupervisor()) {
       // User is supervisor or admin
   }
   ```

4. **`requireLogin()`** - Redirect to login if not logged in
   ```php
   requireLogin(); // Use at top of protected pages
   ```

5. **`requireAdmin()`** - Redirect if not admin
   ```php
   requireAdmin(); // Use for admin-only pages
   ```

6. **`login($username, $password)`** - Login user
   ```php
   $result = login('admin', 'admin123');
   if ($result['success']) {
       // Login successful
   }
   ```

7. **`logout()`** - Logout user
   ```php
   logout();
   ```

8. **`getCurrentUser()`** - Get current logged-in user info
   ```php
   $user = getCurrentUser();
   // Returns: ['id', 'username', 'full_name', 'role']
   ```

9. **`changePassword($user_id, $old_password, $new_password)`** - Change password
   ```php
   $result = changePassword(1, 'oldpass', 'newpass');
   ```

## Usage Examples

### Protect a Page

```php
<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin(); // Redirects to login if not logged in

// Page content here
?>
```

### Admin-Only Page

```php
<?php
require_once __DIR__ . '/includes/auth.php';
requireAdmin(); // Redirects if not admin

// Admin content here
?>
```

### Check User Role

```php
<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = getCurrentUser();
if ($user['role'] === 'admin') {
    // Show admin features
}
?>
```

### Display User Info

```php
<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = getCurrentUser();
echo "Welcome, " . htmlspecialchars($user['full_name']);
echo "Role: " . htmlspecialchars($user['role']);
?>
```

## Session Management

- Sessions are automatically started when `includes/auth.php` is included
- Session variables stored:
  - `$_SESSION['user_id']` - User ID
  - `$_SESSION['username']` - Username
  - `$_SESSION['full_name']` - Full name
  - `$_SESSION['role']` - User role

## Security Features

1. **Password Hashing** - Uses PHP's `password_hash()` with `PASSWORD_DEFAULT`
2. **Password Verification** - Uses `password_verify()` for secure comparison
3. **SQL Injection Protection** - All inputs are escaped using `escapeString()`
4. **Session Security** - Sessions are managed securely
5. **Account Status** - `is_active` field prevents login for disabled accounts
6. **Last Login Tracking** - Records when users last logged in

## Password Management

### Change Password Programmatically

```php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = getCurrentUser();
$result = changePassword(
    $user['id'],
    $_POST['old_password'],
    $_POST['new_password']
);

if ($result['success']) {
    echo "Password changed successfully";
} else {
    echo $result['message'];
}
```

### Generate New Password Hash

Visit: `http://localhost/kabahagi-system/database/generate_passwords.php`

Or use PHP:
```php
$hash = password_hash('your_password', PASSWORD_DEFAULT);
echo $hash;
```

## Login Flow

1. User visits `login.php`
2. Enters username and password
3. Form submits to `login.php` (POST)
4. `login()` function verifies credentials
5. If valid, session is created and user redirected to `index.php`
6. If invalid, error message is displayed

## Logout Flow

1. User clicks logout link
2. Redirects to `logout.php`
3. `logout()` function destroys session
4. User redirected to `login.php`

## Access Control

- **Public Pages:** No authentication required
- **Protected Pages:** Require `requireLogin()`
- **Admin Pages:** Require `requireAdmin()`
- **Supervisor Pages:** Use `isSupervisor()` check

## Next Steps

1. ✅ Database schema updated with password field
2. ✅ Default admin account created
3. ✅ Login page created
4. ✅ Authentication functions created
5. ✅ Session management implemented
6. ⏭️ Add password change page (optional)
7. ⏭️ Add user management page (optional)
8. ⏭️ Add "Remember Me" feature (optional)

## Testing

1. Install database: `http://localhost/kabahagi-system/database/install.php`
2. Visit login: `http://localhost/kabahagi-system/login.php`
3. Login with: `admin` / `admin123`
4. Should redirect to dashboard: `http://localhost/kabahagi-system/index.php`
5. Click logout to test logout functionality











