<?php
declare(strict_types=1);

function academicModules(): array
{
    $facultyQuery = 'SELECT id, name AS caption FROM faculties ORDER BY name';
    $departmentQuery = 'SELECT id, name AS caption FROM departments ORDER BY name';
    return [
        'faculties' => [
            'title' => 'Faculties and fees', 'singular' => 'faculty',
            'description' => 'Set the USD tuition amount each faculty charges per semester.',
            'fields' => static fn () => [
                'code' => field('Faculty code', 'code', 20),
                'name' => field('Faculty name', 'text', 120),
                'semester_fee' => field('Semester fee (USD)', 'money', 11, ['required' => false, 'hint' => 'Leave blank until the fee is approved. Enter 0 for a free semester.']),
            ],
            'select' => "t.id, t.code, t.name, COALESCE(CONCAT('USD ', t.semester_fee), 'Fee not set') AS fee",
            'from' => 'faculties t', 'search' => ['t.code', 't.name'],
            'columns' => ['code' => 'Code', 'name' => 'Faculty', 'fee' => 'Semester fee'], 'label' => 'name',
        ],
        'faculty_departments' => [
            'title' => 'Faculty departments', 'singular' => 'faculty department',
            'description' => 'Assign each department to the faculty that sets its tuition.',
            'fields' => static fn () => [
                'department_id' => relation('Department', $departmentQuery),
                'faculty_id' => relation('Faculty', $facultyQuery),
            ],
            'select' => 't.id, d.name AS department, f.name AS faculty',
            'from' => 'faculty_departments t JOIN departments d ON d.id = t.department_id JOIN faculties f ON f.id = t.faculty_id',
            'search' => ['d.name', 'd.code', 'f.name'],
            'columns' => ['department' => 'Department', 'faculty' => 'Faculty'], 'label' => 'department',
        ],
        'lecturers' => [
            'title' => 'Lecturers', 'singular' => 'lecturer',
            'description' => 'Manage the lecturer directory and assign subjects through Lecturer subjects.',
            'fields' => static fn () => [
                'full_name' => field('Full name', 'text', 120),
                'email' => field('Email', 'email', 180),
                'department_id' => relation('Department', $departmentQuery),
            ],
            'select' => 't.id, t.full_name, t.email, d.name AS department, (SELECT COUNT(*) FROM lecturer_courses lc WHERE lc.lecturer_id = t.id) AS subjects',
            'from' => 'lecturers t JOIN departments d ON d.id = t.department_id',
            'search' => ['t.full_name', 't.email', 'd.name'],
            'columns' => ['full_name' => 'Lecturer', 'email' => 'Email', 'department' => 'Department', 'subjects' => 'Subjects'], 'label' => 'full_name',
        ],
        'lecturer_courses' => [
            'title' => 'Lecturer subjects', 'singular' => 'subject assignment',
            'description' => 'Assign multiple subjects to a lecturer. A subject can have more than one lecturer.',
            'fields' => static fn () => [
                'lecturer_id' => relation('Lecturer', 'SELECT id, full_name AS caption FROM lecturers ORDER BY full_name'),
                'course_id' => relation('Subject', "SELECT id, CONCAT(code, ' — ', title) AS caption FROM courses ORDER BY code"),
            ],
            'select' => 't.id, l.full_name AS lecturer, c.code, c.title',
            'from' => 'lecturer_courses t JOIN lecturers l ON l.id = t.lecturer_id JOIN courses c ON c.id = t.course_id',
            'search' => ['l.full_name', 'c.code', 'c.title'],
            'columns' => ['lecturer' => 'Lecturer', 'code' => 'Subject code', 'title' => 'Subject'], 'label' => 'title',
        ],
        'student_accounts' => [
            'title' => 'Student record links', 'singular' => 'student record link',
            'description' => 'Verify each student’s identity before linking their sign-in to their fee and attendance records.',
            'fields' => static fn () => [
                'student_id' => relation('Student record', "SELECT id, CONCAT(student_no, ' — ', first_name, ' ', last_name) AS caption FROM students ORDER BY student_no"),
                'user_id' => relation('Student portal account', "SELECT id, CONCAT(username, ' — ', first_name, ' ', last_name) AS caption FROM users WHERE role = 'Student' ORDER BY username"),
            ],
            'select' => "t.id, s.student_no, CONCAT_WS(' ', s.first_name, s.last_name) AS student, u.username",
            'from' => 'student_accounts t JOIN students s ON s.id = t.student_id JOIN users u ON u.id = t.user_id',
            'search' => ['s.student_no', 's.first_name', 's.last_name', 'u.username'],
            'columns' => ['student_no' => 'Student ID', 'student' => 'Student', 'username' => 'Portal account'], 'label' => 'student',
        ],
    ];
}
