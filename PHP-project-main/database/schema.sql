CREATE DATABASE IF NOT EXISTS university_sms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university_sms;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    sex ENUM('Female','Male','Prefer not to say') NOT NULL,
    username VARCHAR(32) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    avatar MEDIUMBLOB NULL,
    avatar_mime VARCHAR(32) NULL,
    role ENUM('Admin','Student') NOT NULL DEFAULT 'Student',
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Inactive',
    recovery_hash CHAR(64) NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS remember_tokens (
    selector CHAR(24) PRIMARY KEY,
    verifier_hash CHAR(64) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    session_version INT UNSIGNED NOT NULL,
    idle_until BIGINT UNSIGNED NOT NULL,
    INDEX remember_idle (idle_until),
    CONSTRAINT remember_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_limits (
    bucket CHAR(64) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX expiry_index (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(20) NOT NULL UNIQUE,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    sex ENUM('Female','Male','Prefer not to say') NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    phone VARCHAR(25) NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    admission_date DATE NOT NULL,
    status ENUM('Active','Graduated','Withdrawn') NOT NULL DEFAULT 'Active',
    CONSTRAINT student_department_fk FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    credits TINYINT UNSIGNED NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    CONSTRAINT course_department_fk FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT course_credits CHECK (credits BETWEEN 1 AND 30)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    academic_year CHAR(9) NOT NULL,
    semester ENUM('Semester 1','Semester 2','Semester 3','Semester 4','Semester 5','Semester 6','Semester 7','Semester 8') NOT NULL,
    status ENUM('Enrolled','Completed','Dropped') NOT NULL DEFAULT 'Enrolled',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id, academic_year, semester),
    CONSTRAINT enrollment_student_fk FOREIGN KEY (student_id) REFERENCES students(id),
    CONSTRAINT enrollment_course_fk FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    summary VARCHAR(230) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('Published','Draft') NOT NULL DEFAULT 'Draft',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
