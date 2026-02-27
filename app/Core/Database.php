<?php
/**
 * Database Connection Wrapper (PDO)
 * Singleton Pattern
 */
class Database {
    private static $instance = null;
    private $pdo;
    private $host;
    private $db;
    private $user;
    private $pass;
    private $charset = 'utf8mb4';

    private function __construct() {
        // Load Env if not loaded
        if (!getenv('DB_HOST')) {
            require_once __DIR__ . '/../../load_env.php';
        }

        $this->host = (string) getenv('DB_HOST');
        $this->db = (string) getenv('DB_NAME');
        $this->user = (string) getenv('DB_USER');
        $this->pass = (string) getenv('DB_PASSWORD');
        $this->connect();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        if (!($this->pdo instanceof PDO)) {
            $this->connect();
            return $this->pdo;
        }

        try {
            $this->pdo->query('SELECT 1');
        } catch (\PDOException $e) {
            if ($this->isConnectionError($e)) {
                $this->connect();
            } else {
                throw $e;
            }
        }

        return $this->pdo;
    }

    public function reconnect(): PDO
    {
        $this->connect();
        return $this->pdo;
    }

    private function connect(): void
    {
        $dsn = "mysql:host={$this->host};dbname={$this->db};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+09:00'",
        ];

        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (\PDOException $e) {
            throw new \PDOException($e->getMessage(), (int) $e->getCode());
        }
    }

    private function isConnectionError(\PDOException $e): bool
    {
        $message = strtolower((string) $e->getMessage());
        $code = (string) $e->getCode();

        if (in_array($code, ['2006', '2013'], true)) {
            return true;
        }

        return strpos($message, 'server has gone away') !== false
            || strpos($message, 'lost connection') !== false;
    }
}
