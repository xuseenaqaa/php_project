USE university_sms;

INSERT IGNORE INTO departments (code, name) VALUES
('CS', 'Computer Science'), ('IT', 'Information Technology'), ('BUS', 'Business Administration');

INSERT IGNORE INTO students
(student_no, first_name, last_name, sex, email, phone, department_id, admission_date, status)
VALUES
('ST-26001','Amina','Hassan','Female','amina.hassan@example.test','+252610000101',(SELECT id FROM departments WHERE code='CS'),'2026-09-07','Active'),
('ST-26002','Abdi','Ali','Male','abdi.ali@example.test','+252610000102',(SELECT id FROM departments WHERE code='IT'),'2026-09-07','Active'),
('ST-26003','Hodan','Omar','Female','hodan.omar@example.test','+252610000103',(SELECT id FROM departments WHERE code='BUS'),'2026-09-08','Active'),
('ST-26004','Mohamed','Yusuf','Male','mohamed.yusuf@example.test','+252610000104',(SELECT id FROM departments WHERE code='CS'),'2026-09-08','Active');

INSERT IGNORE INTO courses (code, title, credits, department_id) VALUES
('CS101','Introduction to Programming',3,(SELECT id FROM departments WHERE code='CS')),
('IT205','Database Systems',3,(SELECT id FROM departments WHERE code='IT')),
('BUS110','Principles of Management',3,(SELECT id FROM departments WHERE code='BUS'));

INSERT IGNORE INTO enrollments (student_id,course_id,academic_year,semester,status)
SELECT s.id,c.id,'2026/2027','Semester 1','Enrolled'
FROM students s JOIN courses c ON (s.student_no,c.code) IN
(('ST-26001','CS101'),('ST-26002','IT205'),('ST-26003','BUS110'),('ST-26004','CS101'));

INSERT IGNORE INTO pages (slug, title, summary, body, status) VALUES
('home','University Student Management System','Access the university portal and find information on academic departments, courses and registration.','The University Student Management System supports the administration of student records and course enrollments.

Use the navigation to browse academic information. Sign in to access your account, or register to request a student portal account.','Published'),
('academic-programs','Academic Programs','Explore the academic departments and courses available through the university portal.','The academic directory lists departments and their courses. Course codes and credits help students identify the courses they wish to take.

Check with the registrar for intake dates and course enrollment requirements.','Published'),
('student-registration','Student Registration','Learn how to request access to the student portal.','Select Create account and complete the online form. The registrar reviews new accounts before activating portal access.

Save the recovery code displayed after registration. You can use it to reset your password if you lose access. Creating a portal account is separate from admission and course enrollment.','Published'),
('about','About the Portal','Learn how the portal supports the work of the university registrar.','The registrar uses the portal to maintain academic departments, courses, student records and enrollments. Public announcements and guidance are available through the pages in the navigation.','Published');
