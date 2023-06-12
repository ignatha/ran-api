<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class Charinfo extends Model
{
    protected $connection = 'sqlsrv3';
    protected $table = 'ChaInfo';
    // protected $fillable = [
    //     'UserName','UserID', 'UserPass','UserPass2','UserEmail'
    // ];

    public $timestamps = false;
}
