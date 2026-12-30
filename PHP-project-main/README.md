# University Student Management System

## Coursework overview

This PHP and MySQL application publishes a university course directory and manages students, faculties, lecturers, enrolments, portal accounts, tuition and attendance. Published page titles, summaries and body text come from the `pages` table. The public directory reads faculty, department and course records from MySQL. University contact details, registration instructions and public service descriptions come from `website_content`. Edit them under **Website pages → Edit public website text**. The first public page visit initializes that table from `database/website-content.sql`. On a host where the database user has restricted permissions, import that SQL file with the database setup account before visiting the site.

**Group members**

| Name | Student ID |
| --- | --- |
| Kowther Mohamed Hassan | C1230860 |
| Hussein Mohamed Osman | C1231028 |
| Zakaria Mohamed Nur | C1230304 |

## Demonstrating the requirements

| Requirement | Where to demonstrate it |
| --- | --- |
| Public home with horizontal navigation, services sidebar and footer | `public/index.php`. The sidebar reflows on smaller screens. |
| External stylesheets | `public/style.css`, `public/campus-design.css`, `public/portal-theme.css` and `public/portal-subpages.css`. |
| MySQL connection and prepared statements | `app/helpers.php` provides `db()` and `query()`. `app/bootstrap.php` starts the application and session. |
| Registration | `public/register.php` collects name, sex, credentials, email, telephone and an optional profile photo. The application assigns the account ID, role and initial status. Administrators manage role and status under User accounts. |
| Administrative CRUD | Sign in, open Website pages and create a draft. Update it, check the new title in the list, then delete the draft. Students, courses and other administration modules share `public/manage.php`. |
| Login and logout | `public/login.php` includes Remember me, Sign up and Forgot password. Use Sign out from the dashboard, then revisit the dashboard to check that it requires a sign-in. |
| Session expiry | Sign in with Remember me cleared. Leave the dashboard idle for five minutes and confirm the session-expired message. |
| Validation | Try missing required fields and incorrect email input on registration. The form pages and shared PHP form handlers enforce server-side rules in addition to browser checks. |

## Verification on the local portal

- An administrator session left idle for five minutes redirected automatically to the sign-in page and showed the session-expired message. After sign-out, the dashboard required authentication again.
- The registration server rejected an invalid username and phone number. The admin create forms for courses, departments, enrolments, faculties, faculty departments, lecturer subjects, lecturers, student record links, students, user accounts and website pages marked required fields and included CSRF tokens.
- A temporary content entry was created, updated and deleted through the administrator interface. An invalid content key was rejected by PHP.
- The teacher attendance login opened the subject roster with the Present and Absent controls. The tuition page required a student selection. Recording a tuition payment with live data requires a configured faculty fee and invoice.

## Submission

Commit the PHP source, SQL schema and seed files, stylesheets, images and this README. Keep local database credentials, session files, uploaded user photos and database backups out of the repository. Share the GitHub repository link in the class assignment. The coursework handout lists December 30, 2026 as the deadline and Saturday, January 2, 2027 as the presentation date.

Jamhuriya University of Science & Technology  
Faculty of Computer Science & IT  
Web Application Development — PHP & MySQL

## Project description

This application gives the university registrar a private workspace to maintain students, departments, courses, enrollments, user accounts and public website content. Visitors can read published pages and academic information. Students can request a portal account and view their account once an administrator activates it. Portal accounts and academic student records are maintained separately.

## Requirements

- PHP 8.1 or later with PDO MySQL, mbstring and sessions.
- MySQL 8 or MariaDB 10.4 or later.
- Apache in XAMPP, or the PHP development server.
- The browser needs JavaScript for the on-screen inactivity redirect. The server enforces expiration even with JavaScript disabled.

## Install with XAMPP on Windows

1. Extract the ZIP. Copy the entire **university-student-management-system** folder into **C:\xampp\htdocs**.
2. Start **Apache** and **MySQL** in XAMPP. Open **http://localhost/phpmyadmin/**. From the server-level Import tab, import **database/schema.sql** first, then **database/seed.sql**. The first file creates the **university_sms** database. The second adds fictional sample records and the starter website pages.
3. The default DB connection uses **127.0.0.1**, port **3306**, user **root**, and an empty password, matching a default local XAMPP installation. If your settings differ, copy **app/config.example.php** to **app/config.local.php** and update the values. The local override is excluded from Git. Environment variables **USMS_DB_HOST**, **USMS_DB_PORT**, **USMS_DB_NAME**, **USMS_DB_USER** and **USMS_DB_PASSWORD** are also supported. For the default XAMPP setup, skip the configuration copy.
4. Open PowerShell in the project directory and create the first administrator. The password prompt uses PowerShell 7. The administrator username in this example is **admin**. Choose your own password when prompted.

```powershell
Set-Location C:\xampp\htdocs\university-student-management-system
$env:USMS_ADMIN_PASSWORD = Read-Host 'Enter an administrator password of at least 10 characters' -MaskInput
& C:\xampp\php\php.exe scripts/setup.php admin admin@example.test University Administrator +252610000000
Remove-Item Env:USMS_ADMIN_PASSWORD
```

5. Save the recovery code printed in the terminal. Visit **http://localhost/university-student-management-system/public/** and sign in with **admin** and the password you chose.

If using the PHP development server, run the command below in the project directory after importing SQL and creating the administrator. Open **http://127.0.0.1:8080/**. For any hosted installation, use **public/** as the web document root and configure HTTPS and a dedicated database user.

```powershell
& C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

## Access and password recovery

| Role | Access |
| --- | --- |
| Visitor | Published pages, academic directory, login, signup and password recovery |
| Active Student | Public pages, sign out and the personal account dashboard |
| Active Admin | Dashboard, create/read/update/delete for academic data, website pages and user accounts |

- Public signups are created as inactive Student accounts. Activate them under **User accounts** in the dashboard.
- **Remember me** lets the same browser resume a recent session when its session cookie has closed. Five minutes of inactivity ends both the session and remembered access.
- Password recovery uses a one-time recovery code. Registration and the administrator setup show the first code. A successful reset issues a new code and signs out other sessions. An administrator can issue a replacement on a user account's edit page after verifying the account holder's identity.
- Profile pictures accept JPEG, PNG and WebP up to 2 MB. Pictures are served to their account owner and administrators.
- Departments, students and courses with dependencies require those dependencies to be removed or reassigned before deletion.

## Database relationships

| Parent | Child | Relationship |
| --- | --- | --- |
| departments | students | A department can have many students |
| departments | courses | A department can offer many courses |
| students | enrollments | A student can have many enrollments |
| courses | enrollments | A course can have many enrollments |
| users | remember_tokens | A user can have separate remembered sessions |

An enrollment is unique per student, course, academic year and semester. The database generates IDs for each record. **pages** holds the public page title, slug, summary, body and publishing status.

## Project files

| Path | Purpose |
| --- | --- |
| public/index.php | Database-driven public homepage and public content |
| public/register.php | Account registration and profile picture upload |
| public/login.php, logout.php, forgot-password.php | Authentication and recovery |
| public/dashboard.php, manage.php | Protected dashboard and record administration |
| public/style.css, app.js | Shared responsive stylesheet and inactivity prompt |
| app/helpers.php | PDO database connection and prepared-query helper |
| app/auth.php, bootstrap.php | Authentication, session timeout and request setup |
| app/forms.php, views.php, modules.php | Validation, shared layout and CRUD definitions |
| database/schema.sql, seed.sql | Database tables and sample content |
| scripts/setup.php | Local CLI command to create an administrator |

## Coursework demonstration

1. Open the public home page, view Academic Programs, then publish a new Website page from the admin dashboard and verify it appears in the public navigation.
2. Create a department, a course and a student record. Enroll the student in the course and update the enrollment status. Try adding the same enrollment again and check the validation message.
3. Search the student register. Edit the student's contact details. Delete the enrollment before deleting the linked student or course.
4. Register a Student account in another browser session, save its recovery code and verify it requires activation. Activate the account as Admin and sign in as Student. Verify the student dashboard and access restrictions.
5. Sign out. Use **Forgot password?** with the recovery code. Sign in with the new password and leave the dashboard idle for five minutes to see the expiration message.

## Submission

The coursework brief gives **30 December 2026** as the submission deadline and **2 January 2027** as the presentation date. Submit this repository link through your class Google Classroom. Keep the local database configuration, administrator password and recovery codes private.
