CREATE TABLE IF NOT EXISTS teacher_roll_call_access (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT UNSIGNED NULL UNIQUE,
    course_id INT UNSIGNED NOT NULL,
    lecturer_id INT UNSIGNED NULL,
    username VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    local_only TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (assignment_id) REFERENCES lecturer_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS teacher_roll_call (
    course_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    class_date DATE NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    teacher_account_id INT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (course_id, class_date, student_id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (teacher_account_id) REFERENCES teacher_roll_call_access(id) ON DELETE SET NULL
) ENGINE=InnoDB;
