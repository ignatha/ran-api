<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class Users extends Model
{
    protected $connection = 'sqlsrv';
    protected $table = 'GSUserInfo';
    // protected $table = 'GSUserInfo2';
    protected $fillable = [
        'UserID', 'UserPass','UserEmail','UserAvailable','IsUse2ndPass','UserPin'
    ];

    public $timestamps = false;
}
