<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;

/**
 * Menyiapkan database SQLite lokal: membuat file, menjalankan
 * database/sqlite/schema.sql, dan (opsional) database/sqlite/seed.sql.
 *
 *   php artisan local:db            # buat / migrasi skema
 *   php artisan local:db --seed     # skema + data contoh
 *   php artisan local:db --fresh --seed
 */
class LocalDbCommand extends Command
{
    protected $signature = 'local:db
                            {--seed : Isi data contoh dari database/sqlite/seed.sql}
                            {--fresh : Hapus file SQLite lalu buat ulang}';

    protected $description = 'Siapkan database SQLite untuk menjalankan aplikasi secara lokal';

    public function handle()
    {
        $path = config('database.connections.sqlsrv.database');

        if (config('database.connections.sqlsrv.driver') !== 'sqlite-compat') {
            $this->error('DB_DRIVER belum diset ke "sqlite-compat" di .env (lihat LOCAL.md).');

            return 1;
        }

        if ($this->option('fresh')) {
            foreach (['', '-wal', '-shm'] as $suffix) {
                if (is_file($path.$suffix)) {
                    unlink($path.$suffix);
                }
            }
            $this->line("Dihapus: {$path}");
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        $pdo = new PDO('sqlite:'.$path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA journal_mode = WAL');

        $schema = database_path('sqlite/schema.sql');
        $pdo->exec(file_get_contents($schema));
        $this->info('Skema: '.$schema);

        if ($this->option('seed')) {
            $seed = database_path('sqlite/seed.sql');
            $pdo->exec(file_get_contents($seed));
            $this->info('Seed : '.$seed);
        }

        $this->info('Database lokal siap: '.$path);

        return 0;
    }
}
