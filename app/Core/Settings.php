<?php
require_once __DIR__ . '/Database.php';

class Settings
{
    private static $cache = null;

    public static function get($key, $default = null)
    {
        if (self::$cache === null) {
            self::loadAll();
        }
        // Exact match first
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        // Case-insensitive fallback
        $keyLower = strtolower($key);
        foreach (self::$cache as $k => $v) {
            if (strtolower($k) === $keyLower) {
                return $v;
            }
        }
        return $default;
    }

    public static function set($key, $value, $description = '')
    {
        $db = Database::getInstance()->getConnection();
        if ($value === null) {
            $value = '';
        }

        // Check if a case-variant of this key already exists
        $keyLower = strtolower($key);
        $stmt = $db->prepare("SELECT setting_key FROM site_settings WHERE LOWER(setting_key) = ?");
        $stmt->execute([$keyLower]);
        $existingKey = $stmt->fetchColumn();

        if ($existingKey !== false) {
            // Update existing row using the key that's already in DB
            $stmt = $db->prepare("UPDATE site_settings SET setting_value = ?, description = ?, setting_key = ? WHERE LOWER(setting_key) = ?");
            $stmt->execute([$value, $description, $key, $keyLower]);
            // Remove old cache entry if key case changed
            if (self::$cache !== null && $existingKey !== $key) {
                unset(self::$cache[$existingKey]);
            }
        } else {
            // Insert new row
            $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value, description) VALUES (?, ?, ?)");
            $stmt->execute([$key, $value, $description]);
        }

        // Update cache
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    public static function clearCache()
    {
        self::$cache = null;
    }

    private static function loadAll()
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("SELECT setting_key, setting_value FROM site_settings");
            self::$cache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            self::$cache = [];
        }
    }
}
