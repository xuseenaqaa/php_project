<?php
declare(strict_types=1);

const ACADEMIC_SERVICE_VERSION = 'academic-services-1';
const ATTENDANCE_STATES = ['Present', 'Absent', 'Late', 'Excused'];

function academicServicesReady(): bool
{
    try {
        return (bool) query('SELECT 1 FROM academic_service_versions WHERE version = ?', [ACADEMIC_SERVICE_VERSION])->fetchColumn();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1146) {
            throw $exception;
        }
        return false;
    }
}

function runAcademicSql(string $filename): void
{
    $sql = file_get_contents(__DIR__ . '/../database/' . $filename);
    if ($sql === false) {
        throw new RuntimeException('Could not read the academic services migration.');
    }
    foreach (explode(';', $sql) as $statement) {
        if (trim($statement) !== '') {
            db()->exec($statement);
        }
    }
}

function installBaseAcademicServices(): void
{
    if (academicServicesReady()) {
        return;
    }
    if ((int) query('SELECT GET_LOCK(?, 8)', ['university_sms:academic-services'])->fetchColumn() !== 1) {
        throw new RuntimeException('Academic services setup is already running.');
    }
    try {
        if (academicServicesReady()) {
            return;
        }
        runAcademicSql('academic-services.sql');
        db()->beginTransaction();
        runAcademicSql('academic-catalog.sql');
        query('INSERT INTO academic_service_versions (version) VALUES (?)', [ACADEMIC_SERVICE_VERSION]);
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        query('SELECT RELEASE_LOCK(?)', ['university_sms:academic-services']);
    }
}

function academicSemesters(): array
{
    return array_map(static fn (int $number): string => 'Semester ' . $number, range(1, 8));
}

function installAcademicServices(): void
{
    installBaseAcademicServices();
    $version = 'academic-semesters-8';
    $check = 'SELECT 1 FROM academic_service_versions WHERE version = ?';
    if (query($check, [$version])->fetchColumn()) {
        return;
    }
    $lock = 'university_sms:academic-semesters';
    if ((int) query('SELECT GET_LOCK(?, 8)', [$lock])->fetchColumn() !== 1) {
        throw new RuntimeException('Semester setup is already running.');
    }
    try {
        if (query($check, [$version])->fetchColumn()) {
            return;
        }
        $values = "'" . implode("','", academicSemesters()) . "'";
        db()->exec("ALTER TABLE enrollments MODIFY semester ENUM($values) NOT NULL");
        db()->exec("ALTER TABLE fee_invoices MODIFY semester ENUM($values) NOT NULL");
        query('INSERT INTO academic_service_versions (version) VALUES (?)', [$version]);
    } finally {
        query('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}

function academicStudent(int $userId): int
{
    return (int) query('SELECT student_id FROM student_accounts WHERE user_id = ?', [$userId])->fetchColumn();
}

function websiteContent(): array
{
    $select = 'SELECT content_key, content FROM website_content';
    try {
        return query($select)->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1146) {
            throw $exception;
        }
    }

    runAcademicSql('website-content.sql');
    return query($select)->fetchAll(PDO::FETCH_KEY_PAIR);
}

function currentAcademicYear(): string
{
    $year = (int) date('Y') - ((int) date('n') < 8 ? 1 : 0);
    return $year . '/' . ($year + 1);
}

function moneyCents(string $amount): int
{
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
    return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
}

function usd(string $amount): string
{
    return '$' . number_format(moneyCents($amount) / 100, 2);
}

