# XYZ Police Post – Occurrence Book Management System

A PHP and MySQL web application developed as a programming portfolio project. It demonstrates user authentication, database connectivity, occurrence-record management (create, read, update and delete), and a dashboard with basic incident statistics.

> **Portfolio/demo project only:** This repository is not an official police system and has not been approved for operational use. Use fictional sample data only. Do not enter real complainant details, case information, passwords, or other confidential/personal data.

## Features

- Officer registration and login.
- Password hashing using PHP's `password_hash()` and verification using `password_verify()`.
- Session-protected dashboard and occurrence-management pages.
- Record three occurrence entries in one submission using a database transaction.
- View, edit, and delete occurrence records.
- Dashboard totals and counts grouped by incident type.
- Prepared SQL statements for user-supplied values in database operations.
- Responsive styling for desktop and smaller screens.

## Technology stack

- PHP (procedural PHP with MySQLi)
- MySQL
- HTML5
- CSS3
- Apache (e.g. through XAMPP)

## Requirements

- XAMPP or another local PHP + Apache + MySQL environment.
- PHP with the `mysqli` extension enabled.
- A modern web browser.

## Local installation (XAMPP)

1. Copy the `XYZ_Police_Post_Project` folder into XAMPP's `htdocs` directory.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database.sql` using the **Import** tab. The script creates the `police_ob_db` database and its tables.
5. Check `db_connection.php`. The default settings are for a typical local XAMPP installation (`localhost`, user `root`, empty password). Change them if your local MySQL setup uses different credentials.
6. Visit `http://localhost/XYZ_Police_Post_Project/` in your browser.
7. Register a demo officer account, sign in, and test the occurrence-record workflow using fictional data.

## Main files

| File | Purpose |
|---|---|
| `index.php` | Redirects visitors to the login page or dashboard. |
| `registration.php` | Registers an officer account. |
| `login.php` / `logout.php` | Handles sign-in and sign-out. |
| `homepage.php` | Displays dashboard statistics and occurrence records. |
| `record_occurrence.php` | Saves three occurrence records in a transaction. |
| `edit.php` / `delete.php` | Updates or deletes an occurrence. |
| `db_connection.php` | Connects the application to MySQL. |
| `database.sql` | Creates the database and tables. |
| `style.css` | Application styling. |

## Suggested demonstration

1. Register a fictional demo officer.
2. Sign in and view the dashboard.
3. Add three fictional occurrence entries.
4. Confirm the dashboard totals and incident-type counts update.
5. Edit one entry and verify the updated details.
6. Delete a demo entry after confirmation.
7. Sign out and confirm protected pages redirect to login.

## Current limitations and next improvements

This is a learning/portfolio application, not a production-ready records-management system. Before any real-world deployment, it would need a security review and additional controls. Planned improvements include:

- CSRF tokens on state-changing forms.
- Restricted/approved account creation and role-based access control.
- Audit logging for record creation, edits, and deletion.
- Search, filtering, pagination, and export/print reports.
- Safer environment-based database configuration and deployment guidance.
- Automated tests and more complete input validation.

## Author

Developed as a personal software development portfolio project. Update this section with your name, GitHub profile, and contact details before publishing if you want them displayed publicly.
