<?php
if (!headers_sent()) {
    header('Content-Type: text/plain; charset=UTF-8');
}

$siteUrl = '';
$robotsSetting = 'index,follow';

$settingsPath = __DIR__ . '/../app/Core/Settings.php';
if (file_exists($settingsPath)) {
    require_once $settingsPath;
    if (class_exists('Settings')) {
        $siteUrl = trim((string) Settings::get('SEO_SITE_URL', ''));
        $robotsSetting = trim((string) Settings::get('SEO_ROBOTS', $robotsSetting));
    }
}

if ($siteUrl === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '') {
        $siteUrl = $scheme . '://' . $host;
    }
}

$allowIndex = stripos($robotsSetting, 'noindex') === false;

echo "User-agent: *\n";
if ($allowIndex) {
    echo "Allow: /\n";
} else {
    echo "Disallow: /\n";
}
echo "Disallow: /omu-admin/\n";
echo "Disallow: /api/\n";
echo "Disallow: /storage/\n";

if ($siteUrl !== '') {
    echo "\nSitemap: " . rtrim($siteUrl, '/') . "/sitemap.xml\n";
}
