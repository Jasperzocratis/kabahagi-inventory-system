# Database Setup Guide

## Installation Steps

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Start Apache and MySQL services

2. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Or use MySQL command line:
     ```bash
     mysql -u root -p
     ```
   - Import the schema file:
     ```sql
     source C:/xampp/htdocs/kabahagi-system/database/schema.sql
     ```
   - Or copy and paste the contents of `schema.sql` into phpMyAdmin SQL tab

3. **Verify Database Configuration**
   - Check `includes/db.php` for database credentials:
     - Host: localhost
     - User: root
     - Password: (empty by default)
     - Database: kabahagi_system

4. **Test Connection & Login**
   - Visit: `http://localhost/kabahagi-system/login.php`
   - Use default credentials to login (see Login Credentials below)
   - After login, you'll be redirected to the dashboard

## Database Structure

### Tables Created:

1. **items** - Stores all inventory items
   - Consumable: Drinking Water, Coffin
   - Reusable: Tent, Chairs, Tables, Water Heater, Oxygen

2. **consumable_transactions** - Tracks receipt/release for consumable items
   - Fields: date, purchase_request_no, beneficiary, purpose, quantity, balance, etc.

3. **reusable_transactions** - Tracks borrow/return for reusable items
   - Fields: date, beneficiary, purpose, quantity, balance, status, condition_notes, etc.

4. **beneficiaries** - Stores beneficiary/recipient information

5. **users** - Stores user information and login credentials
   - Fields: username, password (hashed), full_name, role, is_active, last_login
   - Used for both authentication and transaction tracking

## Default Data

The schema includes default items and users:
- Items: Drinking Water, Coffin, Tent, Chairs, Tables, Water Heater, Oxygen
- Users: supervisor, admin, staff

## Login Credentials

**Default accounts (change passwords after first login):**

| Username    | Password        | Role        |
|-------------|-----------------|-------------|
| admin       | admin123        | admin       |
| supervisor  | supervisor123   | supervisor  |
| staff       | staff123        | staff       |

**Access the login page at:** `http://localhost/kabahagi-system/login.php`

**Security Note:** 
- All passwords are securely hashed using PHP's `password_hash()` function
- Change default passwords immediately after first login
- Use the `changePassword()` function in `includes/auth.php` to update passwords

## Features

- ✅ Auto-computation of balances
- ✅ Transaction history tracking
- ✅ Date-based filtering
- ✅ Stock validation (prevents over-release/borrow)
- ✅ Automatic balance recalculation on update/delete
- ✅ Beneficiary management
- ✅ User tracking for received/released/verified
- ✅ Login authentication system
- ✅ Session management
- ✅ Role-based access control (admin, supervisor, staff)

