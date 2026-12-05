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