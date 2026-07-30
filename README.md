# ADFC Guidance

ADFC Guidance is a PHP-based school guidance/counseling web application with role-based interfaces (admin, general counselor, senior staff, and students). It provides appointment scheduling, case management, reporting, and guidance configuration backed by a MySQL-compatible SQL schema.

## Stack
- Language(s): PHP, HTML, CSS, JavaScript, SQL
- Runtime: Plain PHP web app (runs on Apache/Nginx or PHP built-in server)
- Data store: MySQL / MariaDB (SQL dump included)
- Notable components: role-specific frontends in admin_side / gencounselor_side / senior_side / student_side, a SQL schema dump (systemintegration (18).sql), and a vendor/ directory for third-party PHP packages.

## Quick repository map
Top-level (important files and directories)
- activity_debug.log          — runtime/debug log (may contain sensitive info)
- config.php                  — central configuration (DB credentials, settings)
- index.php                   — main entry page
- login_section.php           — login/auth UI and handling
- setup_schoolid.php          — initial setup helper (school ID)
- generate_password.php       — small utility script
- get_courses.php             — small API helper
- systemintegration (18).sql  — database schema & seed data (large)
- admin_side/                 — admin interface, dashboards, appointments, case mgmt, reports
- gencounselor_side/          — general counselor UI (role-specific)
- senior_side/                — senior staff UI (role-specific)
- student_side/               — student UI (role-specific)
- assets/, img/, uploads/     — static assets and uploaded files
- vendor/                     — third-party dependencies (Composer-managed)

Example important files inside admin_side:
- admin_side/admin_dashboard/index.php
- admin_side/admin_dashboard/get_pending_reports.php
- admin_side/appointments/index.php
- admin_side/appointments/operations/create_appointment.php
- admin_side/case_management/index.php
- admin_side/guidance_settings/index.php

## How it fits together
index.php / login_section.php are the public entry points. After authentication the app serves different role-specific dashboards under:
- admin_side/ (administration, user management, reports, appointments, case management)
- gencounselor_side/, senior_side/, student_side/ (role-specific functionality and pages)

Server-side PHP scripts under each "operations" folder implement AJAX endpoints and CRUD operations. The SQL file contains the schema and seed data needed to initialize the database. Static assets and uploaded media are stored in assets/, img/, and uploads/.

## How to run (short path)
1. Clone the repository
   git clone https://github.com/Senpairommel26/Adfc-Guidance.git
   cd Adfc-Guidance

2. Create a MySQL database and import the provided SQL dump:
   mysql -u <user> -p <database_name> < "systemintegration (18).sql"

3. Configure DB credentials and other settings in config.php
   - Edit config.php and set DB_HOST, DB_USER, DB_PASS, DB_NAME (or equivalent keys present there).

4. Ensure uploads/ (and any cache/tmp directories) are writable by the web server:
   chmod -R 775 uploads
   chown -R www-data:www-data uploads   # adjust user/group to your system

5. If the project uses Composer dependencies (vendor/ exists):
   composer install   # run in project root if composer.json is present

6. Serve the app:
   - With Apache/Nginx: point a virtual host document root to the project directory.
   - Quick test with PHP built-in server:
     php -S localhost:8000

7. Open http://localhost:8000/ (or your server host) and use login to access role dashboards.

## Required / recommended environment variables & settings
- MySQL database credentials (configured in config.php)
- PHP 7.4+ recommended (verify installed extensions: mysqli/pdo_mysql, fileinfo, mbstring)
- HTTPS in production; proper file permissions for uploads

## Security & maintenance notes
- config.php likely contains DB credentials — do not commit real credentials to public repos.
- activity_debug.log may contain PII or sensitive runtime data — sanitize or remove before publishing.
- Validate and sanitize all user inputs and prefer prepared statements to avoid SQL injection.
- Keep vendor/ dependencies up to date; run composer audit if composer.json is present.
- Consider adding a .env or config template (config.php.example) and a LICENSE file.

## Suggested next steps (for maintainers)
- Add a README (this file) to the repo root (if you want I can create a PR).
- Create config.php.example and document required keys.
- Add a brief INSTALL.md or setup script that automates DB import and initial admin user creation.
- Remove or sanitize activity_debug.log from the repository history if it contains secrets/PII.

## Contributing
1. Fork the repo and create a feature branch.
2. Make changes, ensure PHP pages render and JS endpoints work.
3. Submit a PR describing the change and any DB migrations required.

## Known artifacts to review
- systemintegration (18).sql — review schema and seeds before importing to production DB.
- activity_debug.log — remove or sanitize if it contains sensitive data.

## Try asking
- Should I create a config.php.example template and modify config.php to load environment variables instead?
- Do you want me to add an INSTALL.md with exact commands for importing "systemintegration (18).sql" and creating an initial admin account?
- Do you want the README to include a mapping of API endpoints (e.g., admin_side/appointments/operations/create_appointment.php, admin_side/case_management/operations/...) and expected request payloads?
