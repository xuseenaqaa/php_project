<?php
declare(strict_types=1);

function modules(): array
{
    $department = static fn (): array => relation('Department', 'SELECT id, name AS caption FROM departments ORDER BY name');
    return [
        'students' => [
            'title' => 'Students', 'singular' => 'student', 'description' => 'Manage the university student register.',
            'fields' => static fn () => [
                'student_no' => field('Student ID', 'code', 20),
                'department_id' => $department(),
                'first_name' => field('First name', 'text', 60),
                'last_name' => field('Last name', 'text', 60),
                'sex' => selectField('Sex', ['Female', 'Male']),
                'email' => field('Email', 'email', 180),
                'phone' => field('Phone', 'tel', 25),
                'admission_date' => field('Admission date', 'date'),
                'status' => selectField('Status', ['Active', 'Graduated', 'Withdrawn']),
            ],
            'select' => "t.id, t.student_no, CONCAT_WS(' ', t.first_name, t.last_name) AS full_name, t.sex, d.name AS department, t.email, t.status",
            'from' => 'students t JOIN departments d ON d.id = t.department_id',
            'search' => ['t.student_no', 't.first_name', 't.last_name', "CONCAT_WS(' ', t.first_name, t.last_name)", 't.email', 'd.name', 't.status'],
            'columns' => [
                'student_no' => 'Student ID', 'full_name' => 'Student', 'sex' => 'Sex',
                'department' => 'Department', 'email' => 'Email', 'status' => 'Status',
            ],
            'label' => 'full_name', 'defaults' => ['status' => 'Active'],
        ],
        'departments' => [
            'title' => 'Departments', 'singular' => 'department', 'description' => 'Maintain academic departments.',
            'fields' => static fn () => ['code' => field('Department code', 'code', 20), 'name' => field('Department name', 'text', 120)],
            'select' => 't.id, t.code, t.name, (SELECT COUNT(*) FROM students s WHERE s.department_id = t.id) AS students',
            'from' => 'departments t', 'search' => ['t.code', 't.name'],
            'columns' => ['code' => 'Code', 'name' => 'Department', 'students' => 'Students'], 'label' => 'name',
        ],
        'courses' => [
            'title' => 'Courses', 'singular' => 'course', 'description' => 'Maintain the university course catalog.',
            'fields' => static fn () => [
                'code' => field('Course code', 'code', 20), 'title' => field('Course title', 'text', 120),
                'department_id' => $department(), 'credits' => field('Credits', 'number'),
            ],
            'select' => 't.id, t.code, t.title, t.credits, d.name AS department',
            'from' => 'courses t JOIN departments d ON d.id = t.department_id',
            'search' => ['t.code', 't.title', 'd.name'], 'columns' => [
                'code' => 'Code', 'title' => 'Course', 'department' => 'Department', 'credits' => 'Credits',
            ], 'label' => 'title',
        ],
        'enrollments' => [
            'title' => 'Enrollments', 'singular' => 'enrollment', 'description' => 'Register up to 50 students per subject, academic year and semester.',
            'fields' => static fn () => [
                'student_id' => relation('Student', "SELECT id, CONCAT(student_no, ' · ', first_name, ' ', last_name) AS caption FROM students ORDER BY student_no"),
                'course_id' => relation('Course', "SELECT id, CONCAT(code, ' · ', title) AS caption FROM courses ORDER BY code"),
                'academic_year' => field('Academic year', 'year', 9, ['hint' => 'Format 2026/2027.']),
                'semester' => selectField('Semester', academicSemesters()),
                'status' => selectField('Status', ['Enrolled', 'Completed', 'Dropped']),
            ],
            'select' => "t.id, CONCAT_WS(' ', s.first_name, s.last_name) AS student, CONCAT(c.code, ' · ', c.title) AS course, t.academic_year, t.semester, t.status",
            'from' => 'enrollments t JOIN students s ON s.id = t.student_id JOIN courses c ON c.id = t.course_id',
            'search' => ['s.student_no', "CONCAT_WS(' ', s.first_name, s.last_name)", 'c.code', 'c.title', 't.academic_year', 't.semester', 't.status'],
            'columns' => ['student' => 'Student', 'course' => 'Course', 'academic_year' => 'Academic year', 'semester' => 'Semester', 'status' => 'Status'],
            'label' => 'student', 'defaults' => ['status' => 'Enrolled', 'semester' => 'Semester 1'],
        ],
        'users' => [
            'title' => 'User accounts', 'singular' => 'user account', 'description' => 'Review registrations, assign access and manage portal accounts.',
            'fields' => static fn (bool $editing) => accountFields($editing) + [
                'role' => selectField('User type', ['Admin', 'Student']),
                'status' => selectField('Account status', ['Active', 'Inactive']),
            ],
            'select' => "t.id, CONCAT_WS(' ', t.first_name, t.last_name) AS full_name, t.username, t.email, t.role, t.status",
            'from' => 'users t', 'search' => ['t.username', "CONCAT_WS(' ', t.first_name, t.last_name)", 't.email', 't.role', 't.status'],
            'columns' => ['full_name' => 'Name', 'username' => 'Username', 'email' => 'Email', 'role' => 'User type', 'status' => 'Status'],
            'label' => 'full_name', 'defaults' => ['role' => 'Student', 'status' => 'Inactive'],
        ],
        'pages' => [
            'title' => 'Website pages', 'singular' => 'website page', 'description' => 'Write and publish content for the public website.',
            'fields' => static fn () => [
                'title' => field('Page title', 'text', 100),
                'slug' => field('URL slug', 'slug', 40, ['hint' => 'Example: registration-guide. The home page uses home.']),
                'summary' => field('Summary', 'text', 230),
                'status' => selectField('Publication status', ['Draft', 'Published']),
                'body' => field('Page content', 'textarea', 12000),
            ],
            'select' => 't.id, t.title, t.slug, t.status, t.updated_at',
            'from' => 'pages t', 'search' => ['t.title', 't.slug', 't.status'],
            'columns' => ['title' => 'Page', 'slug' => 'URL slug', 'status' => 'Status', 'updated_at' => 'Last updated'],
            'label' => 'title', 'defaults' => ['status' => 'Draft'],
        ],
    ];
}

function relation(string $label, string $sql): array
{
    $choices = query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);

    return field($label, 'select', extra: ['choices' => $choices, 'hint' => $choices ? '' : 'Create a related record before saving.']);
}

function recordUrl(string $module, string $action = '', int $id = 0): string
{
    return url('manage.php', array_filter(['module' => $module, 'action' => $action, 'id' => $id]));
}

function saveRecord(string $table, array $data, int $id): int
{
    $columns = array_keys($data);
    if ($id) {
        $assignments = implode(', ', array_map(static fn ($column) => "$column = ?", $columns));
        query("UPDATE $table SET $assignments WHERE id = ?", [...array_values($data), $id]);

        return $id;
    }

    $names = implode(', ', $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    query("INSERT INTO $table ($names) VALUES ($placeholders)", array_values($data));

    return (int) db()->lastInsertId();
}

function remainingEnrollmentSeats(string|int $courseId, string $year, string $semester): int
{
    $count = (int) query("SELECT COUNT(*) FROM enrollments
        WHERE course_id = ? AND academic_year = ? AND semester = ? AND status <> 'Dropped'",
        [$courseId, $year, $semester])->fetchColumn();
    return max(0, 50 - $count);
}

function saveEnrollment(array $data, int $id): int
{
    db()->beginTransaction();
    try {
        if (!query('SELECT id FROM courses WHERE id = ? FOR UPDATE', [$data['course_id']])->fetchColumn()) {
            throw new DomainException('This subject is no longer available.');
        }
        $old = $id ? query('SELECT course_id, academic_year, semester, status FROM enrollments WHERE id = ? FOR UPDATE', [$id])->fetch() : null;
        if ($id && !$old) {
            throw new DomainException('This enrollment is no longer available.');
        }
        $alreadyCounted = $old && $old['status'] !== 'Dropped'
            && (int) $old['course_id'] === (int) $data['course_id']
            && $old['academic_year'] === $data['academic_year']
            && $old['semester'] === $data['semester'];
        if ($data['status'] !== 'Dropped' && !$alreadyCounted
            && remainingEnrollmentSeats($data['course_id'], $data['academic_year'], $data['semester']) === 0) {
            throw new DomainException('This subject has reached its 50-student limit for this semester.');
        }
        $savedId = saveRecord('enrollments', $data, $id);
        db()->commit();
        return $savedId;
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function lockAdministrator(int $actorId): void
{
    $actor = query("SELECT id FROM users WHERE id = ? AND role = 'Admin' AND status = 'Active' FOR UPDATE", [$actorId])->fetch();
    if (!$actor) {
        throw new DomainException('Administrator access changed. Sign in again to continue.');
    }
}

function manageUser(string $action, array $data, int $id, int $actorId): int
{
    if ($id && $id === $actorId && ($action === 'delete' ||
        ($action === 'edit' && ($data['role'] !== 'Admin' || $data['status'] !== 'Active')))) {
        throw new DomainException('You must keep your own administrator account active.');
    }

    db()->beginTransaction();
    try {
        lockAdministrator($actorId);
        $record = $id ? query('SELECT role, status, session_version FROM users WHERE id = ? FOR UPDATE', [$id])->fetch() : null;
        if ($id && !$record) {
            throw new DomainException('This account is no longer available.');
        }
        if ($action === 'delete') {
            query('DELETE FROM users WHERE id = ?', [$id]);
        } else {
            $invalidate = $record && (isset($data['password_hash']) || $data['role'] !== $record['role'] || $data['status'] !== $record['status']);
            if ($invalidate) {
                $data['session_version'] = (int) $record['session_version'] + 1;
                query('DELETE FROM remember_tokens WHERE user_id = ?', [$id]);
            }
            $id = saveRecord('users', $data, $id);
        }
        db()->commit();
    } catch (Throwable $exception) {
        db()->rollBack();
        throw $exception;
    }

    return $id;
}

function issueRecoveryCode(int $id, int $actorId): string
{
    $code = newRecoveryCode();
    db()->beginTransaction();
    try {
        lockAdministrator($actorId);
        $affected = query('UPDATE users SET recovery_hash = ? WHERE id = ?', [recoveryHash($code), $id])->rowCount();
        if ($affected !== 1) {
            throw new DomainException('This account is no longer available.');
        }
        db()->commit();
    } catch (Throwable $exception) {
        db()->rollBack();
        throw $exception;
    }

    return $code;
}
