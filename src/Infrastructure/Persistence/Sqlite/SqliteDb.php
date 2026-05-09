<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\Sqlite;

final class SqliteDb
{
    public static function open(string $sqlitePath): \PDO
    {
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $pdo = new \PDO('sqlite:' . $sqlitePath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (id TEXT PRIMARY KEY, name TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS resources (id TEXT PRIMARY KEY, kind TEXT NOT NULL, name TEXT NOT NULL, baseCreditsPerHour INTEGER NOT NULL);
            CREATE TABLE IF NOT EXISTS reservations (id TEXT PRIMARY KEY, userId TEXT NOT NULL, start TEXT NOT NULL, end TEXT NOT NULL, status TEXT NOT NULL, debitedCredits INTEGER NOT NULL, createdAt TEXT NOT NULL, cancelledAt TEXT NULL);
            CREATE TABLE IF NOT EXISTS reservation_resources (reservationId TEXT NOT NULL, resourceId TEXT NOT NULL, PRIMARY KEY (reservationId, resourceId));
            CREATE TABLE IF NOT EXISTS ledger (id TEXT PRIMARY KEY, userId TEXT NOT NULL, direction TEXT NOT NULL, amount INTEGER NOT NULL, reason TEXT NOT NULL, referenceId TEXT NULL, createdAt TEXT NOT NULL);
        ");

        return $pdo;
    }
}

