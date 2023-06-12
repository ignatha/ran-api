<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class UserCounts extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'UserCount';
    protected $fillable = [
        'PlayerCount', 'InsertionTime'
    ];

    public $timestamps = false;
}
