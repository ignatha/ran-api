<?php

namespace App\Providers;

use App\Database\SqliteCompatConnection;
use App\Database\SqliteCompatConnector;
use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan driver database "sqlite-compat" yang dipakai mode lokal
 * (lihat config/database.php dan LOCAL.md).
 */
class LocalDatabaseServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind('db.connector.sqlite-compat', function () {
            return new SqliteCompatConnector;
        });

        \Illuminate\Database\Connection::resolverFor('sqlite-compat', function ($pdo, $database, $prefix, array $config) {
            return new SqliteCompatConnection($pdo, $database, $prefix, $config);
        });
    }
}
