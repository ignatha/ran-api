<?php

/*
|--------------------------------------------------------------------------
| Mode lokal (SQLite)
|--------------------------------------------------------------------------
| Bila DB_DRIVER=sqlite-compat di .env, semua koneksi (sqlsrv/sqlsrv2..5 dan
| mysql) diarahkan ke satu file SQLite. Alias "database" SQL Server
| (RanUser, RanGameS1, dst) di-ATTACH oleh App\Database\SqliteCompatConnector
| sehingga query lama "RanGameS1.dbo.ChaInfo" tetap berjalan.
| Di produksi DB_DRIVER tidak diisi, jadi konfigurasi asli tidak berubah.
*/
$localMode = env('DB_DRIVER') === 'sqlite-compat';
$localDatabase = env('DB_DATABASE_LOCAL', database_path('sqlite/local.sqlite'));
$localAliases = ['RanUser', 'RanPanel2', 'RanGameS1', 'RanShop', 'RanLogS1'];

$localConnection = [
    'driver' => 'sqlite-compat',
    'database' => $localDatabase,
    'prefix' => '',
    'foreign_key_constraints' => false,
    'attach' => array_fill_keys($localAliases, $localDatabase),
];

$sqlServerConnection = function ($database) {
    return [
        'driver' => env('DB_CONNECTION'),
        'host' => env('DB_HOST'),
        'port' => env('DB_PORT'),
        'database' => $database,
        'username' => env('DB_USERNAME'),
        'password' => env('DB_PASSWORD'),
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
    ];
};

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => $localMode ? $localConnection : [
            'driver' => 'mysql',
            'host' => env('DB_HOST_SECOND'),
            'port' => env('DB_PORT_SECOND'),
            'database' => env('DB_DATABASE_FOURTH'),
            'username' => env('DB_USERNAME_SECOND'),
            'password' => env('DB_PASSWORD_SECOND'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'schema' => 'public',

            'sslmode' => 'prefer',
        ],

        'sqlsrv' => $localMode ? $localConnection : $sqlServerConnection(env('DB_DATABASE')),

        'sqlsrv2' => $localMode ? $localConnection : $sqlServerConnection(env('DB_DATABASE_SECOND')),

        'sqlsrv3' => $localMode ? $localConnection : $sqlServerConnection(env('DB_DATABASE_THIRD')),

        'sqlsrv4' => $localMode ? $localConnection : $sqlServerConnection(env('DB_DATABASE_FIFTH')),

        'sqlsrv5' => $localMode ? $localConnection : $sqlServerConnection(env('DB_DATABASE_SIX')),

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'client' => 'predis',

        'default' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', 6379),
            'database' => env('REDIS_DB', 0),
        ],

        'cache' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', 6379),
            'database' => env('REDIS_CACHE_DB', 1),
        ],

    ],

];
