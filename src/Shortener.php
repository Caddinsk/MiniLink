<?php

declare(strict_types=1);

namespace MiniLink;

use InvalidArgumentException;
use PDO;

final class Shortener
{
    private PDO $pdo;

    public function __construct(string $dsn)
    {
        $this->pdo = new PDO($dsn);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->migrate();
    }

    private function migrate(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS links (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                url TEXT NOT NULL,
                clicks INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )'
        );
    }

    public function create(string $url, ?string $customCode = null): array
    {
        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Invalid URL provided.');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new InvalidArgumentException('Only http and https URLs are allowed.');
        }

        if ($customCode !== null && trim($customCode) !== '') {
            $code = trim($customCode);
            if (!preg_match('/^[a-zA-Z0-9_-]{3,32}$/', $code)) {
                throw new InvalidArgumentException('Custom code must be 3-32 alphanumeric, dash, or underscore characters.');
            }
        } else {
            $code = $this->generateUniqueCode();
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('INSERT INTO links (code, url, clicks, created_at) VALUES (:code, :url, 0, :now)');
        $stmt->execute([':code' => $code, ':url' => $url, ':now' => $now]);

        return [
            'code' => $code,
            'url' => $url,
            'clicks' => 0,
            'created_at' => $now,
        ];
    }

    public function resolveAndTrack(string $code): ?string
    {
        $stmt = $this->pdo->prepare('SELECT id, url FROM links WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $upd = $this->pdo->prepare('UPDATE links SET clicks = clicks + 1 WHERE id = :id');
        $upd->execute([':id' => $row['id']]);

        return (string) $row['url'];
    }

    /** @return array<int, array<string, mixed>> */
    public function listRecent(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare('SELECT code, url, clicks, created_at FROM links ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function generateUniqueCode(int $length = 6): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $max = strlen($alphabet) - 1;
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
            $chk = $this->pdo->prepare('SELECT 1 FROM links WHERE code = :code LIMIT 1');
            $chk->execute([':code' => $code]);
            if (!$chk->fetch()) {
                return $code;
            }
        }
        return bin2hex(random_bytes(4));
    }
}
