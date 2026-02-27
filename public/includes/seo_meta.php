<?php
if (!function_exists('omu_seo_normalize_url')) {
    function omu_seo_normalize_url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $path = substr($url, 0, 1) === '/' ? $url : ('/' . $url);
        if ($host === '') {
            return $path;
        }
        return $scheme . '://' . $host . $path;
    }
}

if (!function_exists('omu_resolve_seo_meta')) {
    function omu_resolve_seo_meta(array $options = []): array
    {
        $defaults = [
            'site_url' => '',
            'site_name' => 'OMU',
            'default_title' => 'OMU - AI Music Generator',
            'title_suffix' => 'OMU',
            'default_description' => 'Create your own music with OMU.',
            'default_keywords' => '',
            'default_image' => '/images/omu-logo.png',
            'robots' => 'index,follow',
            'twitter_card' => 'summary_large_image',
            'google_verification' => '',
            'naver_verification' => '',
            'bing_verification' => '',
            'extra_head' => '',
        ];

        $settingsPath = __DIR__ . '/../../app/Core/Settings.php';
        if (file_exists($settingsPath)) {
            require_once $settingsPath;
            if (class_exists('Settings')) {
                $defaults['site_url'] = (string) Settings::get('SEO_SITE_URL', $defaults['site_url']);
                $defaults['site_name'] = (string) Settings::get('SEO_SITE_NAME', $defaults['site_name']);
                $defaults['default_title'] = (string) Settings::get('SEO_DEFAULT_TITLE', $defaults['default_title']);
                $defaults['title_suffix'] = (string) Settings::get('SEO_TITLE_SUFFIX', $defaults['title_suffix']);
                $defaults['default_description'] = (string) Settings::get('SEO_DEFAULT_DESCRIPTION', $defaults['default_description']);
                $defaults['default_keywords'] = (string) Settings::get('SEO_DEFAULT_KEYWORDS', $defaults['default_keywords']);
                $defaults['default_image'] = (string) Settings::get('SEO_DEFAULT_IMAGE', $defaults['default_image']);
                $defaults['robots'] = (string) Settings::get('SEO_ROBOTS', $defaults['robots']);
                $defaults['twitter_card'] = (string) Settings::get('SEO_TWITTER_CARD', $defaults['twitter_card']);
                $defaults['google_verification'] = (string) Settings::get('SEO_GOOGLE_VERIFICATION', '');
                $defaults['naver_verification'] = (string) Settings::get('SEO_NAVER_VERIFICATION', '');
                $defaults['bing_verification'] = (string) Settings::get('SEO_BING_VERIFICATION', '');
                $defaults['extra_head'] = (string) Settings::get('SEO_EXTRA_HEAD', '');
            }
        }

        $title = trim((string) ($options['title'] ?? ''));
        if ($title === '') {
            $title = $defaults['default_title'];
        }
        if ($title === '') {
            $title = $defaults['site_name'];
        }

        $titleSuffix = trim((string) ($options['title_suffix'] ?? $defaults['title_suffix']));
        if ($titleSuffix !== '' && stripos($title, $titleSuffix) === false) {
            $title .= ' | ' . $titleSuffix;
        }

        $description = trim((string) ($options['description'] ?? $defaults['default_description']));
        $keywords = trim((string) ($options['keywords'] ?? $defaults['default_keywords']));
        $robots = trim((string) ($options['robots'] ?? $defaults['robots']));
        $siteName = trim((string) ($options['site_name'] ?? $defaults['site_name']));
        $twitterCard = trim((string) ($options['twitter_card'] ?? $defaults['twitter_card']));
        if ($twitterCard === '') {
            $twitterCard = 'summary_large_image';
        }

        $siteUrl = trim((string) ($options['site_url'] ?? $defaults['site_url']));
        $canonicalUrl = trim((string) ($options['canonical'] ?? ''));
        if ($canonicalUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
            $requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
            if ($siteUrl !== '') {
                $canonicalUrl = rtrim($siteUrl, '/') . $requestPath;
            } else {
                $canonicalUrl = $host !== '' ? ($scheme . '://' . $host . $requestPath) : $requestPath;
            }
        }

        $rawImage = trim((string) ($options['image'] ?? $defaults['default_image']));
        $imageUrl = omu_seo_normalize_url($rawImage);

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'robots' => $robots,
            'site_name' => $siteName,
            'twitter_card' => $twitterCard,
            'canonical' => $canonicalUrl,
            'image' => $imageUrl,
            'google_verification' => trim((string) ($options['google_verification'] ?? $defaults['google_verification'])),
            'naver_verification' => trim((string) ($options['naver_verification'] ?? $defaults['naver_verification'])),
            'bing_verification' => trim((string) ($options['bing_verification'] ?? $defaults['bing_verification'])),
            'extra_head' => (string) ($options['extra_head'] ?? $defaults['extra_head']),
        ];
    }
}

if (!function_exists('omu_render_seo_meta')) {
    function omu_render_seo_meta(array $options = []): string
    {
        $seo = omu_resolve_seo_meta($options);
        $escape = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        $lines = [];
        $lines[] = '<title>' . $escape($seo['title']) . '</title>';
        $lines[] = '<meta name="description" content="' . $escape($seo['description']) . '">';
        if ($seo['keywords'] !== '') {
            $lines[] = '<meta name="keywords" content="' . $escape($seo['keywords']) . '">';
        }
        $lines[] = '<meta name="robots" content="' . $escape($seo['robots']) . '">';
        $lines[] = '<link rel="canonical" href="' . $escape($seo['canonical']) . '">';
        $lines[] = '<meta property="og:type" content="website">';
        $lines[] = '<meta property="og:site_name" content="' . $escape($seo['site_name']) . '">';
        $lines[] = '<meta property="og:title" content="' . $escape($seo['title']) . '">';
        $lines[] = '<meta property="og:description" content="' . $escape($seo['description']) . '">';
        $lines[] = '<meta property="og:url" content="' . $escape($seo['canonical']) . '">';
        if ($seo['image'] !== '') {
            $lines[] = '<meta property="og:image" content="' . $escape($seo['image']) . '">';
        }
        $lines[] = '<meta name="twitter:card" content="' . $escape($seo['twitter_card']) . '">';
        $lines[] = '<meta name="twitter:title" content="' . $escape($seo['title']) . '">';
        $lines[] = '<meta name="twitter:description" content="' . $escape($seo['description']) . '">';
        if ($seo['image'] !== '') {
            $lines[] = '<meta name="twitter:image" content="' . $escape($seo['image']) . '">';
        }
        if ($seo['google_verification'] !== '') {
            $lines[] = '<meta name="google-site-verification" content="' . $escape($seo['google_verification']) . '">';
        }
        if ($seo['naver_verification'] !== '') {
            $lines[] = '<meta name="naver-site-verification" content="' . $escape($seo['naver_verification']) . '">';
        }
        if ($seo['bing_verification'] !== '') {
            $lines[] = '<meta name="msvalidate.01" content="' . $escape($seo['bing_verification']) . '">';
        }
        if (trim($seo['extra_head']) !== '') {
            $lines[] = $seo['extra_head'];
        }

        return implode("\n    ", $lines);
    }
}
