<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class ItemLogs extends Model
{
    protected $connection = 'sqlsrv5';
    protected $table = 'dbo.ItemLog';
}
