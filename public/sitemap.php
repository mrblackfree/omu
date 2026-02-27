<?php
if (!headers_sent()) {
    header('Content-Type: application/xml; charset=UTF-8');
}

require_once __DIR__ . '/../load_env.php';

$siteUrl = '';
$settingsPath = __DIR__ . '/../app/Core/Settings.php';
if (file_exists($settingsPath)) {
    require_once $settingsPath;
    if (class_exists('Settings')) {
        $siteUrl = trim((string) Settings::get('SEO_SITE_URL', ''));
    }
}

if ($siteUrl === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $siteUrl = $host !== '' ? ($scheme . '://' . $host) : '';
}
$siteUrl = rtrim($siteUrl, '/');

$nowIso = gmdate('c');
$urls = [
    ['path' => '/', 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => $nowIso],
    ['path' => '/studio/', 'changefreq' => 'daily', 'priority' => '0.9', 'lastmod' => $nowIso],
    ['path' => '/studio/explore.php', 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => $nowIso],
    ['path' => '/studio/pricing.php', 'changefreq' => 'weekly', 'priority' => '0.7', 'lastmod' => $nowIso],
];

$dbPath = __DIR__ . '/../app/Core/Database.php';
if ($siteUrl !== '' && file_exists($dbPath)) {
    require_once $dbPath;
    if (class_exists('Database')) {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("
                SELECT id, updated_at, created_at
                FROM user_songs
                WHERE is_public = 1
                ORDER BY COALESCE(updated_at, created_at) DESC
                LIMIT 300
            ");
            $songs = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            foreach ($songs as $song) {
                $songId = (int) ($song['id'] ?? 0);
                if ($songId <= 0) {
                    continue;
                }
                $lastmodRaw = (string) ($song['updated_at'] ?? $song['created_at'] ?? '');
                $lastmodTs = $lastmodRaw !== '' ? strtotime($lastmodRaw) : false;
                $urls[] = [
                    'path' => '/studio/explore.php?song=' . $songId,
                    'changefreq' => 'weekly',
                    'priority' => '0.5',
                    'lastmod' => $lastmodTs ? gmdate('c', $lastmodTs) : $nowIso
                ];
            }
        } catch (Throwable $e) {
            // Keep sitemap rendering stable even when DB is unavailable.
        }
    }
}

$xmlEscape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
};

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

foreach ($urls as $item) {
    $path = (string) ($item['path'] ?? '/');
    if ($path === '') {
        $path = '/';
    }
    $loc = $siteUrl !== '' ? ($siteUrl . $path) : $path;
    $lastmod = (string) ($item['lastmod'] ?? $nowIso);
    $changefreq = (string) ($item['changefreq'] ?? 'weekly');
    $priority = (string) ($item['priority'] ?? '0.5');

    echo "  <url>\n";
    echo "    <loc>" . $xmlEscape($loc) . "</loc>\n";
    echo "    <lastmod>" . $xmlEscape($lastmod) . "</lastmod>\n";
    echo "    <changefreq>" . $xmlEscape($changefreq) . "</changefreq>\n";
    echo "    <priority>" . $xmlEscape($priority) . "</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
