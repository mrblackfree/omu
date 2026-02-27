<?php
header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: public, max-age=300');

$scriptPath = __DIR__ . '/community-ui.js';
if (is_file($scriptPath)) {
    readfile($scriptPath);
    exit;
}

http_response_code(404);
echo "console.warn('community-ui script not found');";