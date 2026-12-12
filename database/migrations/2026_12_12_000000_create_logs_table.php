<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Database log aplikasi API.
 *
 * Model App\Model\Api\Logs secara eksplisit memakai koneksi "mysql".
 * Karena default koneksi produksi adalah SQL Server, migration ini juga
 * menetapkan koneksi agar log table tidak dibuat di RanUser secara keliru.
 */
class CreateLogsTable extends Migration
{
    /** @var string */
    protected $connection = 'mysql';

    public function up()
    {
        Schema::connection($this->connection)->create('logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('username', 100)->nullable();
            $table->string('user_email', 255)->nullable();
            $table->string('method', 100)->nullable();
            $table->longText('data')->nullable();
            $table->longText('err_response')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['username', 'created_at'], 'logs_username_created_at_idx');
            $table->index('method', 'logs_method_idx');
        });
    }

    public function down()
    {
        Schema::connection($this->connection)->dropIfExists('logs');
    }
}
