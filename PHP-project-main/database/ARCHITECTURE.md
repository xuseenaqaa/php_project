# University Management System architecture

This implements stages 1 and 2 of the coursework brief. The current portal runs Core PHP with PDO and MySQL on XAMPP. Keep its existing public entry points and its application, database and scripts directories. The new SQL targets a fresh university_management database. The portal at 127.0.0.1:8173 currently uses university_sms.

## Application boundaries

| Directory or entry point | Responsibility |
| --- | --- |
| public/ | Web root. Public pages, authentication and authenticated module entry points. |
| app/ | PDO connection, authorization, forms, shared views and module rules. Database credentials belong in environment variables or the private local configuration file. |
| database/ | SQL installation and documented database migrations. |
| scripts/ | CLI-only maintenance, administrator creation and verification. |
| public/assets/ | Local, licensed interface assets and public photos. Keep private uploads outside the web root and serve them through authorized PHP routes. |

Use existing PHP routes and sessions. Incrementally add Bootstrap 5 and Font Awesome to a shared layout without replacing working routes or losing each form’s validation. Implement filtering and pagination on the server. Return JSON only for interactive behavior that benefits from AJAX.

## Access rules

| Role | Scope |
| --- | --- |
| Admin | Manage users and roles, all modules, and public content. |
| Registrar | Manage students, departments, courses, lecturer assignments, enrollments and schedules. |
| Accountant | Manage invoices, payments and receipts. Access only the student identifiers needed for those records. |
| Lecturer | View assigned subjects and rosters, record those students’ attendance and draft examination results. |
| Student | Read only their own profile, enrollments, attendance, balances, payments and published results. |

Enforce authorization server-side on every read and write. Student identity comes from student_accounts and lecturer identity from lecturer_accounts. Lecturer course access comes from lecturer_courses. Protect mutations with CSRF checks, PDO prepared statements and validated data. Keep the five-minute server-side inactivity timeout and ensure remembered access cannot bypass it. Public registration creates inactive Student accounts. Create an administrator with the existing CLI setup using an operator-supplied password.

## Data model

| Area | Tables or views and their responsibilities |
| --- | --- |
| Institutional structure | faculties, departments, faculty_departments, department_heads, academic_programs, academic_terms. |
| People and access | students, lecturers, users, student_accounts, lecturer_accounts, remember_tokens, auth_limits. |
| Teaching and attendance | courses, lecturer_courses, enrollments, attendance_marks, classrooms, timetable_entries. |
| Finance | fee_invoices, fee_invoice_items, fee_payments, fee_invoice_balances. |
| Assessments | exams, exam_results, grade_bands, graded_exam_results. |
| Library | books, book_loans, book_availability. |
| Public content | pages, announcements, events, campus_gallery, university_settings. |

### Rules for the next implementation stages

- A course roster uses enrollments for the chosen subject, academic year and semester. Keep the eight semester values and the existing limit of 50 non-dropped enrollments per course and term. Serialize seat allocation by locking the course row in the enrollment transaction. Enroll existing students explicitly. The demo roster has two fictional students.
- Attendance is unique per enrollment and date. Present/Absent controls remain the quick-marking workflow. Preserve Late and Excused for authorized detailed edits. Attendance reports should state how each status affects percentages and omit days without recorded marks.
- Invoice totals are issued snapshots. Create the invoice and its fee items in one transaction. Lock the invoice before recording or correcting a payment. Compute paid, remaining and status from payment records. Every payment belongs to an invoice that identifies its student.
- Results belong to an exam and to an enrollment in the same course and term. The starting assessment split is 20/30/50 with sample grade bands. Confirm these academic rules before using them for real grades.
- Timetable endpoints must reject overlapping room and lecturer slots, including intervals that start at different times. Day 1 is Monday. Library endpoints must lock the book row and check availability before issuing a copy.
- Public queries should return only published content. Keep image credit and license details for sourced photographs. Use existing campus imagery where its rights are clear and add role-appropriate photographs during public and module UI work. Request permission before using personal student or staff photos as public content.

## Install and verify the SQL on XAMPP

1. Start MySQL in XAMPP. Open phpMyAdmin and use the server-level Import tab.
2. Import database/university_management.sql with a MySQL account allowed to create databases, tables and views. The script creates university_management and uses that database.
3. Confirm the tables and three views exist. In the university_management SQL tab, use the checks below. The fresh seed contains 8 terms, 4 courses, 2 students and 2 enrollments.
4. Keep the current PHP portal connected to university_sms until a tested data migration and cutover have been completed. The new users table starts empty. Stage 3 configures the new authentication connection against a test installation.

```sql
SELECT COUNT(*) AS terms FROM academic_terms;
SELECT COUNT(*) AS courses FROM courses;
SELECT COUNT(*) AS students FROM students;
SELECT COUNT(*) AS enrollments FROM enrollments;
SELECT book_code, available_copies FROM book_availability;
```

## Preserve the existing portal data

Before cutover, export university_sms to a private backup and inspect the live schema read-only. Rehearse the import on a separate database, retaining primary keys, existing password hashes, enrollments, attendance marks, invoices, payments and page content. Create parent records and all existing terms before importing children.

The current localhost portal also has a separate teacher subject login and roll-call flow. Inventory those accounts and marks before migration. Preserve the source records. Only map roll-call marks into the canonical enrollment-based attendance records once the correct student, subject and term are established. Existing users with Admin and Student roles retain their role names. The new Registrar, Accountant and Lecturer roles are modeled here and must receive explicit route enforcement before assignment in the new application.

Reconcile record counts, payment totals and orphan checks before switching the database connection. Keep the prior configuration and backup available to recover the current portal. Do not import demonstration enrollments into the real records.
