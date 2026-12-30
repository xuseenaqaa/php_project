CREATE TABLE IF NOT EXISTS website_content (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    content_key VARCHAR(80) NOT NULL UNIQUE,
    content TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO website_content (content_key, content) VALUES
    ('university.name', 'Jamhuriya University of Science & Technology'),
    ('university.location', 'Mogadishu, Somalia'),
    ('university.email', 'info@just.edu.so'),
    ('home.directory', 'Departments, courses and credits'),
    ('home.registration', 'How to request portal access'),
    ('home.account', 'Review your portal details'),
    ('home.recovery', 'Reset your portal password'),
    ('registration.request', 'New accounts are reviewed by the university registrar.'),
    ('registration.account', 'Open your dashboard to review your account details.'),
    ('registration.step1-title', 'Submit your request'),
    ('registration.step1-text', 'Enter your name, contact details and preferred username.'),
    ('registration.step2-title', 'Save your recovery code'),
    ('registration.step2-text', 'Keep the code somewhere private. You can use it to reset your password.'),
    ('registration.step3-title', 'Wait for activation'),
    ('registration.step3-text', 'Sign in once the registrar has approved your account.'),
    ('about.programs', 'Browse departments, courses and credits.'),
    ('about.registration', 'See how to register and activate an account.'),
    ('about.account', 'Access the student portal.');
