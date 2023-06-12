<?php

namespace App\Model\Api;

use Illuminate\Database\Eloquent\Model;

class Purchases extends Model
{
    protected $connection = 'sqlsrv4';
    protected $table = 'ShopPurchase';
    protected $fillable = [
        'UserUID', 'ProductNum','PurPrice','PurIDRef','PurFlag'
    ];

    public $timestamps = false;
}
