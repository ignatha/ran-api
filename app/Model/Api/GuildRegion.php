<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class GuildRegion extends Model
{
    protected $connection = 'sqlsrv3';
    protected $table = 'GuildRegion';
  
    public $timestamps = false;
}
