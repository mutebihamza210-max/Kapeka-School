# EMPS School Website

The pages share one PHP API and MySQL database. Serve this folder through Apache/PHP (for example, XAMPP) so browser requests can reach the API. Opening HTML files directly with file:// will not run the backend.

## Create the database

Import sql/database.sql in phpMyAdmin, or run this from a terminal:

    mysql -u root -p < sql/database.sql

The script creates the emps_school_portal database, portal tables, admission applications, and contact messages.

## Configure the connection

The API reads these environment variables:

- EMPS_DB_HOST (default: localhost)
- EMPS_DB_NAME (default: emps_school_portal)
- EMPS_DB_USER (default: root)
- EMPS_DB_PASS (default: empty, for a default local XAMPP install only)

Set them in the PHP server environment before deployment. Use a dedicated database user and password on a live server.

## Connected pages

- application.html saves admissions through api/submit_application.php.
- contact.html saves messages through api/submit_contact.php.
- portal.html authenticates students and loads fees, results, and class timetables through the other api endpoints.
- The shared navigation links the pages together.