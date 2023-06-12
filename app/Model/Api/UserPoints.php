<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class UserPoints extends Model
{
    protected $connection = 'sqlsrv2';
    protected $table = 'Points';
    protected $fillable = [
        'UserNum','UserName','EPoint'
    ];

    public $timestamps = false;
}
