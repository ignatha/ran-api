<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class Items extends Model
{
    protected $connection = 'sqlsrv4';
    protected $table = 'ShopItemMap';
    protected $fillable = [
        'ItemMain', 'ItemSub','ItemName','hidden','ItemPrice','Itemstock','ItemSS','date','ItemComment'
    ];

    public $timestamps = false;
}
