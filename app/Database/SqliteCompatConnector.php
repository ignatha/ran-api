<?php

namespace App\Database;

use Illuminate\Database\Connectors\SQLiteConnector;

/**
 * Connector SQLite untuk mode lokal.
 *
 * - Semua "database" logis (RanUser, RanPanel2, RanGameS1, RanShop,
 *   RanLogS1, ...) di-ATTACH sebagai alias ke satu file SQLite, sehingga
 *   query lama seperti "RanGameS1.dbo.ChaInfo" tetap jalan.
 * - PDO di-cache statis supaya semua koneksi Laravel (sqlsrv, sqlsrv2..5,
 *   mysql) memakai handle yang sama. Ini mencegah "database is locked"
 *   saat dua connection menulis file yang sama.
 */
class SqliteCompatConnector extends SQLiteConnector
{
    /**
     * @var \PDO[]
     */
    protected static $shared = [];

    public function connect(array $config)
    {
        $path = realpath($config['database']) ?: $config['database'];
        $key = $path.'|'.md5(json_encode($config['attach'] ?? []));

        if (isset(static::$shared[$key])) {
            return static::$shared[$key];
        }

        $pdo = parent::connect($config);

        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        foreach (($config['attach'] ?? []) as $alias => $aliasPath) {
            $aliasPath = realpath($aliasPath) ?: $aliasPath;
            $pdo->exec('ATTACH DATABASE '.$pdo->quote($aliasPath).' AS "'.$alias.'"');
        }

        return static::$shared[$key] = $pdo;
    }
}
