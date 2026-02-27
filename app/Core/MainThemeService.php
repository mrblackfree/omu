<?php
require_once __DIR__ . '/Settings.php';

class MainThemeService
{
    public const DEFAULT_THEME = 'default';
    private const SETTING_KEY = 'MAIN_HOME_THEME';

    public static function getThemeCatalog(): array
    {
        $rootPath = dirname(__DIR__, 2);
        $catalog = [
            self::DEFAULT_THEME => [
                'slug' => self::DEFAULT_THEME,
                'label' => 'Default Main Theme',
                'description' => 'Current default homepage layout.',
                'file' => null,
                'preview_url' => '/',
            ],
            'kids_cards' => [
                'slug' => 'kids_cards',
                'label' => 'Kids Cards Theme',
                'description' => 'Card-style homepage focused on kids song creation.',
                'file' => $rootPath . '/public/themes/kids_cards_theme.php',
                'preview_url' => '/?theme_preview=kids_cards',
            ],
            'studio_direct' => [
                'slug' => 'studio_direct',
                'label' => 'Studio Direct Theme',
                'description' => 'Homepage optimized for direct Studio entry.',
                'file' => $rootPath . '/public/themes/studio_direct_theme.php',
                'preview_url' => '/?theme_preview=studio_direct',
            ],
        ];

        foreach ($catalog as $slug => &$theme) {
            $file = (string) ($theme['file'] ?? '');
            $theme['slug'] = $slug;
            $theme['is_available'] = ($file === '') ? true : is_file($file);
        }
        unset($theme);

        return $catalog;
    }

    public static function normalizeThemeSlug(string $themeSlug): string
    {
        $slug = strtolower(trim($themeSlug));
        if ($slug === '') {
            return self::DEFAULT_THEME;
        }

        $slug = (string) preg_replace('/[^a-z0-9_-]/', '', $slug);
        if ($slug === '') {
            return self::DEFAULT_THEME;
        }

        $catalog = self::getThemeCatalog();
        if (!isset($catalog[$slug])) {
            return self::DEFAULT_THEME;
        }

        if (empty($catalog[$slug]['is_available'])) {
            return self::DEFAULT_THEME;
        }

        return $slug;
    }

    public static function getSelectedThemeSlug(): string
    {
        $saved = (string) Settings::get(self::SETTING_KEY, self::DEFAULT_THEME);
        return self::normalizeThemeSlug($saved);
    }

    public static function saveSelectedThemeSlug(string $themeSlug): string
    {
        $normalized = self::normalizeThemeSlug($themeSlug);
        Settings::set(self::SETTING_KEY, $normalized, 'Public homepage theme slug');
        return $normalized;
    }

    public static function resolveThemeFile(string $themeSlug): ?string
    {
        $normalized = self::normalizeThemeSlug($themeSlug);
        if ($normalized === self::DEFAULT_THEME) {
            return null;
        }

        $catalog = self::getThemeCatalog();
        $file = (string) ($catalog[$normalized]['file'] ?? '');
        if ($file === '' || !is_file($file)) {
            return null;
        }

        return $file;
    }

    public static function getThemeOptionsForAdmin(): array
    {
        $options = [];
        foreach (self::getThemeCatalog() as $theme) {
            $options[] = [
                'slug' => (string) ($theme['slug'] ?? self::DEFAULT_THEME),
                'label' => (string) ($theme['label'] ?? ''),
                'description' => (string) ($theme['description'] ?? ''),
                'preview_url' => (string) ($theme['preview_url'] ?? '/'),
                'is_available' => !empty($theme['is_available']),
            ];
        }
        return $options;
    }
}