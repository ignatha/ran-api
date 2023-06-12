<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class UserInven extends Model
{
    protected $connection = 'sqlsrv3';
    protected $table = 'UserInven';
 
}
