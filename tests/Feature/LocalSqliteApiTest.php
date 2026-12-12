<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Tests\TestCase;

/**
 * Uji API terhadap database SQLite lokal (mode sqlite-compat).
 *
 * Tidak menyentuh SQL Server staging: driver dipaksa sqlite-compat dan
 * file database dibuat sementara per kelas tes.
 */
class LocalSqliteApiTest extends TestCase
{
    /** @var string */
    protected static $databasePath;

    public function createApplication()
    {
        if (static::$databasePath === null) {
            static::$databasePath = tempnam(sys_get_temp_dir(), 'apiran-').'.sqlite';
            @unlink(static::$databasePath);
            touch(static::$databasePath);

            $pdo = new \PDO('sqlite:'.static::$databasePath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec(file_get_contents(__DIR__.'/../../database/sqlite/schema.sql'));
            $pdo->exec(file_get_contents(__DIR__.'/../../database/sqlite/seed.sql'));
        }

        putenv('DB_DRIVER=sqlite-compat');
        putenv('DB_DATABASE_LOCAL='.static::$databasePath);

        $app = require __DIR__.'/../../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public static function tearDownAfterClass(): void
    {
        foreach (['', '-wal', '-shm'] as $suffix) {
            if (static::$databasePath && is_file(static::$databasePath.$suffix)) {
                unlink(static::$databasePath.$suffix);
            }
        }

        static::$databasePath = null;
    }

    protected function apiHeaders()
    {
        $time = (string) time();
        $signature = hash_hmac('sha256', '6fl7j1OZDukiVKATsjyP'.$time, 'IHF7deJwSyhSaThIDm8Z');

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_APP-ID' => '51t3ranr3',
            'HTTP_TIME' => $time,
            'HTTP_SIGNATURE' => $signature,
        ];
    }

    protected function callApi($uri, array $payload)
    {
        return $this->json('POST', '/api/v1/'.$uri, $payload, $this->apiHeaders());
    }

    public function testMemakaiDriverSqlite()
    {
        $this->assertSame('sqlite-compat', config('database.connections.sqlsrv.driver'));
        $this->assertSame(static::$databasePath, config('database.connections.sqlsrv.database'));
    }

    public function testCheckUserBerhasil()
    {
        $response = $this->callApi('check_user', [
            'username' => 'tester',
            'password' => 'tester123',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['code' => 200, 'stat' => true]);
    }

    public function testCheckUserPasswordSalah()
    {
        $response = $this->callApi('check_user', [
            'username' => 'tester',
            'password' => 'salah',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['code' => 106, 'stat' => false]);
    }

    public function testGetChar()
    {
        $response = $this->callApi('get_char', ['username' => 'tester']);

        $response->assertStatus(200);
        $this->assertStringContainsString('HeroTester', $response->json('message'));
    }

    public function testRegisterLaluBisaLogin()
    {
        $this->callApi('register', [
            'username' => 'userbaru',
            'email' => 'userbaru@example.com',
            'password' => 'rahasia123',
        ])->assertJson(['code' => 200, 'stat' => true]);

        $this->callApi('check_user', [
            'username' => 'userbaru',
            'password' => 'rahasia123',
        ])->assertJson(['code' => 200, 'stat' => true]);
    }

    public function testLeaderboardMembacaQuerySqlServer()
    {
        $response = $this->callApi('get_leaderboard', ['criteria' => 'playerrankingall']);

        $response->assertStatus(200);
        $this->assertStringContainsString('HeroTester', $response->json('message'));
    }

    public function testLaporanGmCommandMemakaiJoinLintasDatabase()
    {
        $response = $this->callApi('get_gmcommandreport', ['charname' => 'HeroTester']);

        $response->assertStatus(200);
        $response->assertJson(['code' => 200]);
        $this->assertStringContainsString('/getmoney', $response->json('message'));
    }

    public function testTanpaHeaderAuthDitolak()
    {
        $this->postJson('/api/v1/get_char', ['username' => 'tester'])
            ->assertStatus(503)
            ->assertJson(['code' => 901]);
    }
}
