<?php
declare(strict_types=1);

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: public, max-age=300');

$scriptPath = __DIR__ . '/text-repair-global.js';
if (is_file($scriptPath)) {
    readfile($scriptPath);
    exit;
}

http_response_code(404);
echo "console.warn('text-repair script not found');";

