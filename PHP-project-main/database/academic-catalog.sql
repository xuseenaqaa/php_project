INSERT INTO faculties (code, name) VALUES
    ('COMPUTING', 'Faculty of Computer Science and Information Technology'),
    ('BUSINESS', 'Faculty of Business Administration')
ON DUPLICATE KEY UPDATE code = VALUES(code);

INSERT INTO faculty_departments (department_id, faculty_id)
SELECT d.id, f.id FROM departments d JOIN faculties f
    ON f.code = CASE WHEN d.code = 'BUS' THEN 'BUSINESS' ELSE 'COMPUTING' END
WHERE d.code IN ('BUS', 'CS', 'IT')
ON DUPLICATE KEY UPDATE faculty_id = faculty_departments.faculty_id;

INSERT INTO courses (code, title, credits, department_id)
SELECT subject.code, subject.title, subject.credits, d.id
FROM (
    SELECT 'CS102' AS code, 'Object-Oriented Programming' AS title, 3 AS credits, 'CS' AS dept
    UNION ALL SELECT 'CS201', 'Data Structures and Algorithms', 3, 'CS'
    UNION ALL SELECT 'CS202', 'Discrete Mathematics', 3, 'CS'
    UNION ALL SELECT 'CS203', 'Computer Organization', 3, 'CS'
    UNION ALL SELECT 'CS301', 'Operating Systems', 3, 'CS'
    UNION ALL SELECT 'CS302', 'Software Engineering', 3, 'CS'
    UNION ALL SELECT 'CS303', 'Artificial Intelligence', 3, 'CS'
    UNION ALL SELECT 'IT101', 'Introduction to Information Technology', 3, 'IT'
    UNION ALL SELECT 'IT102', 'Web Development', 3, 'IT'
    UNION ALL SELECT 'IT201', 'Computer Networks', 3, 'IT'
    UNION ALL SELECT 'IT202', 'Information Security', 3, 'IT'
    UNION ALL SELECT 'IT301', 'Systems Administration', 3, 'IT'
    UNION ALL SELECT 'IT302', 'Cloud Computing', 3, 'IT'
    UNION ALL SELECT 'BUS120', 'Principles of Accounting', 3, 'BUS'
    UNION ALL SELECT 'BUS201', 'Business Communication', 3, 'BUS'
    UNION ALL SELECT 'BUS202', 'Principles of Marketing', 3, 'BUS'
    UNION ALL SELECT 'BUS203', 'Microeconomics', 3, 'BUS'
    UNION ALL SELECT 'BUS301', 'Human Resource Management', 3, 'BUS'
    UNION ALL SELECT 'BUS302', 'Entrepreneurship', 3, 'BUS'
) AS subject JOIN departments d ON d.code = subject.dept
ON DUPLICATE KEY UPDATE id = courses.id;
