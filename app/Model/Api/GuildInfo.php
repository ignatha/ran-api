<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class GuildInfo extends Model
{
    protected $connection = 'sqlsrv3';
    protected $table = 'GuildInfo';
  
    public $timestamps = false;
}
