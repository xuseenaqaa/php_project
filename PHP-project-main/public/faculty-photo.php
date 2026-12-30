<?php
declare(strict_types=1);

$encoded = file_get_contents(__DIR__ . '/../app/faculty-photos.base64');
$photo = $encoded === false ? false : base64_decode($encoded, true);
if ($photo === false || !str_starts_with($photo, "\x89PNG\r\n\x1a\n")) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($photo));
echo $photo;
