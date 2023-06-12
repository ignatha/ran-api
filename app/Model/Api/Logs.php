<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class Logs extends Model
{
    protected $connection = 'mysql';
    protected $table = 'logs';
    protected $fillable = [
        'username', 'user_email','method','data','err_response','ip_address', 'created_at'
    ];

    public $timestamps = false;
}
