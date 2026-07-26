# Database Schema

**This file should contain the exported SQL schema for the `leave_system_db` database.**

## How to Generate

1. Open **phpMyAdmin** in your browser.
2. Select the `leave_system_db` database.
3. Click **Export** → **Quick** → **SQL** → **Go**.
4. Save the downloaded file as `database/schema.sql`.
5. Commit it to the repository (**structure only, no data**).

## How to Import

1. Open **phpMyAdmin**.
2. Create a new database named `leave_system_db`.
3. Click **Import** → choose `schema.sql` → **Go**.

> ⚠️ Do NOT include any row data (student names, leave records, etc.) in the schema file.
> Export structure only to protect user privacy.
