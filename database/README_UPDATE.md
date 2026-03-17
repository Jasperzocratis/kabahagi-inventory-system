# Database Update Instructions

## For New Installations
If you're installing the system for the first time, simply run `schema.sql` - it already includes all required columns including:
- `particulars` column
- `release_recipient` column  
- `received_by_staff_id` column
- `verified_by_supervisor_id` column
- `supervisors` table
- `staff` table

## For Existing Databases
If you have an existing database that was created before these columns were added, run `update_schema.sql` ONCE to add the missing columns.

### Steps:
1. Open phpMyAdmin or MySQL command line
2. Select your database: `kabahagi_system`
3. Run the `update_schema.sql` script
4. If you get errors about columns already existing, that's fine - it means they're already there

The schema.sql file is the complete, up-to-date schema with all columns included.

