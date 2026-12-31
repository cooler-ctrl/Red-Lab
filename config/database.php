<?php
/**
 * RedLab - Database Configuration
 * Lidhja me databazën MySQL përmes PDO
 */

// Parametrat e databazës
define('DB_HOST', getenv('REDLAB_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('REDLAB_DB_NAME') ?: 'redlab');
define('DB_USER', getenv('REDLAB_DB_USER') ?: 'root');
define('DB_PASS', getenv('REDLAB_DB_PASS') !== false ? getenv('REDLAB_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Krijo lidhjen me databazën
 * @return PDO|null
 */
function getDBConnection(): ?PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Në prodhim, mos shfaq mesazhin e plotë të gabimit
            error_log("Database Connection Error: " . $e->getMessage());
            die("Gabim në lidhjen me databazën. Kontrollo konfigurimin.");
        }
    }

    return $pdo;
}
