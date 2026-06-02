<?php
/**
 * Database Configuration
 * Market Vendor Management System
 *
 * Supports multiple database drivers:
 *   - mysql   : MySQL / MariaDB
 *   - sqlite  : SQLite (file-based)
 *   - pgsql   : PostgreSQL
 *   - mongodb : MongoDB (NoSQL — separate connection, not PDO-compatible)
 *
 * Set DB_DRIVER to one of the above. The getDbConnection() function returns
 * a PDO instance for relational drivers. Use getMongoDbConnection() for MongoDB.
 */

// ── Load .env file manually ────────────────────────────────────────────
// Standalone PHP pages don't use Laravel's Dotenv, so we load the .env
// values directly to override any Windows system environment variables.
$envFilePath = __DIR__ . '/../.env';
if (file_exists($envFilePath)) {
    $envLines = file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $envLine) {
        $envLine = trim($envLine);
        // Skip comments, template markers, and section headers
        if ($envLine === '' || $envLine[0] === '#' || $envLine[0] === '[') {
            continue;
        }
        if (strpos($envLine, '=') !== false) {
            list($envKey, $envValue) = explode('=', $envLine, 2);
            $envKey = trim($envKey);
            $envValue = trim($envValue);
            // Strip surrounding quotes
            if ((strlen($envValue) >= 2) &&
                (($envValue[0] === '"' && $envValue[strlen($envValue) - 1] === '"') ||
                 ($envValue[0] === "'" && $envValue[strlen($envValue) - 1] === "'"))) {
                $envValue = substr($envValue, 1, -1);
            }
            // Strip inline comments (everything after first unquoted #)
            $hashPos = strpos($envValue, '#');
            if ($hashPos !== false) {
                $envValue = substr($envValue, 0, $hashPos);
            }
            $envValue = trim($envValue);
            putenv("$envKey=$envValue");
        }
    }
}

// ── Driver selection ──────────────────────────────────────────────────
// Use getenv() after putenv() above loaded .env values
$envDriver = getenv('DB_DRIVER') ?: (defined('DB_DRIVER') ? DB_DRIVER : 'sqlite');
define('DB_DRIVER', $envDriver);

// ── Connection settings per driver ─────────────────────────────────────
define('DB_HOST', getenv('DB_HOST') ?: (defined('DB_HOST') ? DB_HOST : '127.0.0.1'));
define('DB_PORT', getenv('DB_PORT') ?: (defined('DB_PORT') ? DB_PORT : '3306'));
define('DB_NAME', getenv('DB_DATABASE') ?: (defined('DB_NAME') ? DB_NAME : 'database'));
define('DB_USER', getenv('DB_USERNAME') ?: (defined('DB_USER') ? DB_USER : 'root'));
define('DB_PASS', getenv('DB_PASSWORD') ?: (defined('DB_PASS') ? DB_PASS : ''));
define('DB_CHARSET', 'utf8mb4');

// SQLite-specific: path to the database file
define('DB_PATH', getenv('DB_DATABASE')
    ? (strpos(getenv('DB_DATABASE'), DIRECTORY_SEPARATOR) !== false
        ? getenv('DB_DATABASE')
        : __DIR__ . '/../database/' . getenv('DB_DATABASE'))
    : (defined('DB_PATH') ? DB_PATH : __DIR__ . '/../database/database.sqlite'));

// ── PDO connection factory ─────────────────────────────────────────────

/**
 * Get a PDO database connection for the configured relational driver.
 * @return PDO
 * @throws PDOException
 */
function getDbConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = DB_DRIVER;

    // If MongoDB is requested via getDbConnection(), throw a clear error
    if ($driver === 'mongodb') {
        throw new \RuntimeException(
            'MongoDB does not use PDO. Use getMongoDbConnection() instead of getDbConnection().'
        );
    }

    try {
        switch ($driver) {
            case 'mysql':
                $pdo = buildMysqlConnection();
                break;

            case 'sqlite':
                $pdo = buildSqliteConnection();
                break;

            case 'pgsql':
                $pdo = buildPgsqlConnection();
                break;

            default:
                throw new \InvalidArgumentException(
                    "Unsupported database driver: '$driver'. Use 'mysql', 'sqlite', 'pgsql', or 'mongodb'."
                );
        }

        return $pdo;
    } catch (PDOException $e) {
        die("Database connection failed [driver: $driver]: " . $e->getMessage());
    }
}

// ── Driver-specific builders ───────────────────────────────────────────

/**
 * Build a MySQL PDO connection.
 */
function buildMysqlConnection(): PDO {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    return new PDO($dsn, DB_USER, DB_PASS, $options);
}

/**
 * Build a SQLite PDO connection.
 */
function buildSqliteConnection(): PDO {
    $dsn = "sqlite:" . DB_PATH;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, null, null, $options);
    // Enable foreign key enforcement (disabled by default in SQLite)
    $pdo->exec("PRAGMA foreign_keys = ON");
    // WAL mode for better concurrent read performance
    $pdo->exec("PRAGMA journal_mode = WAL");
    return $pdo;
}

/**
 * Build a PostgreSQL PDO connection.
 */
function buildPgsqlConnection(): PDO {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    return new PDO($dsn, DB_USER, DB_PASS, $options);
}

// ── MongoDB connection ─────────────────────────────────────────────────

/**
 * Get a MongoDB client instance.
 * Requires the mongodb/mongodb Composer package and ext-mongodb PHP extension.
 *
 * Usage:
 *   $mongo = getMongoDbConnection();
 *   $collection = $mongo->selectDatabase('market_db')->selectCollection('vendors');
 *   $result = $collection->find([...]);
 *
 * @return MongoDB\Client|null  Returns null if the MongoDB library is not installed.
 */
function getMongoDbConnection(): ?MongoDB\Client {
    static $client = null;
    if ($client !== null) {
        return $client;
    }

    if (!class_exists('MongoDB\\Client')) {
        throw new \RuntimeException(
            'MongoDB library not installed. Run: composer require mongodb/mongodb'
        );
    }

    $uri = getenv('MONGODB_URI') ?: 'mongodb://' . DB_HOST . ':' . (getenv('DB_PORT') ?: '27017');
    $options = [];

    $username = DB_USER;
    $password = DB_PASS;
    if (!empty($username)) {
        $options['username'] = $username;
        $options['password'] = $password;
    }

    $client = new MongoDB\Client($uri, $options);
    return $client;
}
