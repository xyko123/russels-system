<?php
/**
 * Database-Backed PHP Session Handler (for Vercel Serverless / Multi-Instance Hosting)
 * Persists PHP sessions & CSRF tokens in MySQL / TiDB Cloud across serverless containers.
 */

declare(strict_types=1);

class DbSessionHandler implements SessionHandlerInterface {
    private ?PDO $pdo = null;
    private bool $tableEnsured = false;

    private function conn(): ?PDO {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        try {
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
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];
            if (!in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
                foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'] as $caFile) {
                    if (is_file($caFile)) {
                        $options[PDO::MYSQL_ATTR_SSL_CA] = $caFile;
                        break;
                    }
                }
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            if (!$this->tableEnsured) {
                $this->pdo->exec("
                    CREATE TABLE IF NOT EXISTS `php_sessions` (
                        `id` VARCHAR(128) NOT NULL PRIMARY KEY,
                        `data` MEDIUMTEXT NOT NULL,
                        `updated_at` INT UNSIGNED NOT NULL,
                        INDEX `idx_php_sessions_updated` (`updated_at`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
                $this->tableEnsured = true;
            }
            return $this->pdo;
        } catch (Throwable $e) {
            error_log('DbSessionHandler connection error: ' . $e->getMessage());
            return null;
        }
    }

    public function open(string $path, string $name): bool {
        return $this->conn() !== null;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $pdo = $this->conn();
        if ($pdo === null) {
            return '';
        }
        try {
            $stmt = $pdo->prepare('SELECT `data` FROM `php_sessions` WHERE `id` = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            return $row ? (string)$row['data'] : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        $pdo = $this->conn();
        if ($pdo === null) {
            return false;
        }
        try {
            $stmt = $pdo->prepare('
                INSERT INTO `php_sessions` (`id`, `data`, `updated_at`)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `updated_at` = VALUES(`updated_at`)
            ');
            return $stmt->execute([$id, $data, time()]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool {
        $pdo = $this->conn();
        if ($pdo === null) {
            return true;
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM `php_sessions` WHERE `id` = ?');
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        $pdo = $this->conn();
        if ($pdo === null) {
            return 0;
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM `php_sessions` WHERE `updated_at` < ?');
            $stmt->execute([time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
