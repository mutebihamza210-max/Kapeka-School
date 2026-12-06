# Kapeeka High School Portal

A school website and student portal built with HTML, CSS, JavaScript, PHP, and MySQL. The included KHS crest is a placeholder; replace it with the official school branding before public launch.

## Database setup

Import sql/database.sql using phpMyAdmin, or run from the project folder:

    mysql -u root -p < sql/database.sql

The script creates the kapeeka_high_school_portal database and the student, fees, timetable, results, applications, contact message, and school tutor knowledge tables. Add Kapeeka-approved student accounts, fees, timetables, and results before students sign in. The tutor knowledge table contains public school information and starter answers for admissions, classes, fees, the portal, contact, and visits.

For an existing installation, select the school's database in phpMyAdmin and import `sql/tutor-knowledge.sql` to add the tutor table and starter information. Update the `school_knowledge` rows as school programmes and policies are confirmed. The website does not currently publish subject combinations or a detailed curriculum, so the tutor directs those questions to the school.

## Staff and student directory

The student portal includes a directory for searching staff by name or subject and students by name or class. Directory searches require a signed-in student account. Student search results show only names and classes. Staff contact details should be entered only after the school approves them.

For an existing database, import `sql/staff-directory.sql` into the school's database. Add approved staff records to `staff_directory` with each person's name, phone, email, and subject. The student directory reads current student names and classes from the existing `students` table; it does not expose registration numbers or parent contacts.

To add a staff member, replace the example values with school-approved details and run this in phpMyAdmin's SQL tab:

    INSERT INTO staff_directory (full_name, phone, email, subject)
    VALUES ('Full name', '+256 700 000 000', 'name@school.ug', 'Mathematics');

## Student fee payments

The portal includes fee balances and a mobile money payment form for MTN MoMo and Airtel Money. For an existing database, import `sql/fee-payments.sql` after selecting the Kapeeka portal database in phpMyAdmin. New imports of `sql/database.sql` or `sql/hosting-schema.sql` create this table automatically. Only provider-confirmed payments reduce a student's balance; pending requests reserve the requested amount until the provider confirms or declines them and appear in the student's payment history.

Real collections require the school to register as a merchant with each provider and configure its approved server credentials. Set these variables in the PHP server environment; never put provider secrets in HTML or JavaScript:

- MTN: `KHS_MTN_SUBSCRIPTION_KEY`, `KHS_MTN_API_USER`, and `KHS_MTN_API_KEY`. Optional: `KHS_MTN_BASE_URL` (defaults to MTN sandbox) and `KHS_MTN_TARGET_ENV` (defaults to `sandbox`; use the environment value issued for the school's production account).
- Airtel: `KHS_AIRTEL_CLIENT_ID` and `KHS_AIRTEL_CLIENT_SECRET`. Optional: `KHS_AIRTEL_BASE_URL` (defaults to Airtel UAT).

For this computer's XAMPP installation, add the `SetEnv` lines for the provider accounts the school has received to `C:\Users\A1\OneDrive\Desktop\Kapeeka\apache\conf\extra\httpd-xampp.conf`, then restart Apache in the XAMPP Control Panel. Keep this file outside `htdocs`; never commit real credentials. Example with placeholders:

    SetEnv KHS_MTN_SUBSCRIPTION_KEY "replace-with-school-mtn-key"
    SetEnv KHS_MTN_API_USER "replace-with-school-mtn-api-user"
    SetEnv KHS_MTN_API_KEY "replace-with-school-mtn-api-key"
    SetEnv KHS_AIRTEL_CLIENT_ID "replace-with-school-airtel-client-id"
    SetEnv KHS_AIRTEL_CLIENT_SECRET "replace-with-school-airtel-client-secret"

Use each provider's sandbox/UAT credentials and endpoint first. For production, use the production endpoint and target environment supplied by the provider after onboarding and approval. A payment is requested on the student's phone; the student must approve it, then use **Check status** in the portal. The server queries the selected provider before recording success. The school must confirm its merchant account, currency, and approved fee collection procedures before accepting live payments.

## Database connection

The PHP API reads these environment variables:

- KHS_DB_HOST (default: localhost)
- KHS_DB_NAME (default: kapeeka_high_school_portal)
- KHS_DB_USER (default: root)
- KHS_DB_PASS (default: empty for a default local XAMPP install only)

Use a dedicated MySQL account and a strong password on a live server.

## School tutor

Open `tutor.html` from the website or choose **Ask Tutor** in the navigation. It retrieves answers from the `school_knowledge` table and works without an AI provider. To enable generated, conversational answers, set `KHS_OPENAI_API_KEY` in the PHP server environment. Optionally set `KHS_OPENAI_MODEL` to choose a model; the default is `gpt-6.2-sol`. The API key stays on the server. When configured, the tutor sends the question and matching public school information to the OpenAI Responses API; requests set `store` to `false`. Provider usage may incur charges. The tutor does not read student accounts, marks, or fee records.

## Run the site

Serve the folder through Apache with PHP and the PDO MySQL extension enabled. Opening the HTML files directly with file:// will not run the PHP API.

For a local XAMPP setup, put the project folder at `C:\xampp\htdocs\EMPS`, start **Apache** and **MySQL** in the XAMPP Control Panel, import `sql/database.sql` through phpMyAdmin for a new database, then open `http://localhost/EMPS/tutor.html`. VS Code Live Server serves static files and cannot execute `api/tutor.php`.

GitHub Pages can host the static pages, but it cannot run the PHP/MySQL portal API. Use a PHP-capable web host for the complete portal and point the site to that host.

## Shared hosting deployment

1. Create a MySQL/MariaDB database and a dedicated database user in the hosting control panel.
2. Select that database in phpMyAdmin and import `sql/hosting-schema.sql`. The hosting import file does not try to create a database, since shared hosting usually creates it in the control panel.
3. Set `KHS_DB_HOST`, `KHS_DB_NAME`, `KHS_DB_USER`, and `KHS_DB_PASS` in the hosting environment. Use the exact database and user names shown by the control panel; they may include an account prefix. The live API refuses the local `root`/empty-password defaults.
4. Upload the project files to the domain's document root. Keep the `sql` directory protected; its `.htaccess` denies web access.
5. Enable the host's SSL certificate, then enable HTTPS redirection in its control panel.
6. Add approved student accounts and portal records to the hosted database after it is configured. Do not upload a local database backup or student records to the public GitHub repository.

Before purchasing hosting, confirm it supports PHP 8.0 or newer, PDO MySQL, MySQL/MariaDB, SSL, and secure database configuration. The PHP API uses environment variables for the hosted database credentials.
