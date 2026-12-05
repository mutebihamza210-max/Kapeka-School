# Kapeeka High School Portal

A school website and student portal built with HTML, CSS, JavaScript, PHP, and MySQL. The included KHS crest is a placeholder; replace it with the official school branding before public launch.

## Database setup

Import sql/database.sql using phpMyAdmin, or run from the project folder:

    mysql -u root -p < sql/database.sql

The script creates the kapeeka_high_school_portal database and the student, fees, timetable, results, applications, and contact message tables. The database tables are created empty. Add Kapeeka-approved student accounts, fees, timetables, and results before students sign in.

## Database connection

The PHP API reads these environment variables:

- KHS_DB_HOST (default: localhost)
- KHS_DB_NAME (default: kapeeka_high_school_portal)
- KHS_DB_USER (default: root)
- KHS_DB_PASS (default: empty for a default local XAMPP install only)

Use a dedicated MySQL account and a strong password on a live server.

## Run the site

Serve the folder through Apache with PHP and the PDO MySQL extension enabled. Opening the HTML files directly with file:// will not run the PHP API.

GitHub Pages can host the static pages, but it cannot run the PHP/MySQL portal API. Use a PHP-capable web host for the complete portal and point the site to that host.

## Shared hosting deployment

1. Create a MySQL/MariaDB database and a dedicated database user in the hosting control panel.
2. Select that database in phpMyAdmin and import `sql/hosting-schema.sql`. The hosting import file does not try to create a database, since shared hosting usually creates it in the control panel.
3. Set `KHS_DB_HOST`, `KHS_DB_NAME`, `KHS_DB_USER`, and `KHS_DB_PASS` in the hosting environment. Use the exact database and user names shown by the control panel; they may include an account prefix. The live API refuses the local `root`/empty-password defaults.
4. Upload the project files to the domain's document root. Keep the `sql` directory protected; its `.htaccess` denies web access.
5. Enable the host's SSL certificate, then enable HTTPS redirection in its control panel.
6. Add approved student accounts and portal records to the hosted database after it is configured. Do not upload a local database backup or student records to the public GitHub repository.

Before purchasing hosting, confirm it supports PHP 8.0 or newer, PDO MySQL, MySQL/MariaDB, SSL, and secure database configuration. The PHP API uses environment variables for the hosted database credentials.
