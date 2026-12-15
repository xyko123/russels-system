<?php
/**
 * Database Connection using PDO
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/config.php';

function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Enforce true prepared statements
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        // Enable TLS automatically when connecting to a remote cloud MySQL host (e.g. TiDB Cloud / Aiven)
        if (!in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
            foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'] as $caFile) {
                if (is_file($caFile)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caFile;
                    break;
                }
            }
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Display helpful setup message for students/examiners running in XAMPP
            die('
            <div style="font-family: Arial, sans-serif; max-width: 650px; margin: 50px auto; padding: 25px; border: 1px solid #e3342f; background: #fff5f5; border-radius: 8px;">
                <h2 style="color: #e3342f; margin-top: 0;">Database Connection Error</h2>
                <p><strong>System was unable to connect to the MySQL database.</strong></p>
                <p><strong>Error Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>
                <hr style="border: 0; border-top: 1px solid #fecaca; margin: 15px 0;">
                <h4 style="margin-bottom: 5px;">Quick Setup Guide for XAMPP:</h4>
                <ol style="line-height: 1.6;">
                    <li>Open <strong>XAMPP Control Panel</strong> and ensure <strong>Apache</strong> and <strong>MySQL</strong> are started.</li>
                    <li>Open your browser and navigate to <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>
                    <li>Click <strong>Import</strong> tab.</li>
                    <li>Select the database script: <code>database/russels_db.sql</code> and click <strong>Go</strong>.</li>
                    <li>Refresh this page.</li>
                </ol>
            </div>
            ');
        }
    }

    return $pdo;
}
