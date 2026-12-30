<?php
declare(strict_types=1);

function showFacultyPhoto(string $departmentCode): void
{
    $panel = match (strtoupper(trim($departmentCode))) {
        'BUS' => 'business',
        'CS' => 'computing',
        'IT' => 'technology',
        default => null,
    };
    if ($panel === null || !is_file(__DIR__ . '/faculty-photos.base64')) {
        return;
    }
    ?>
    <div class="faculty-photo faculty-photo--<?= e($panel) ?>">
        <img src="faculty-photo.php" alt="" loading="lazy" decoding="async">
    </div>
    <?php
}
