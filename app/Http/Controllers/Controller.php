<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Digunakan sebagai pengecekan inputan web utama ada param yg kosong
     * 
     *
     * @param  [array] $data [bergantung dari function yg merequest method checkIn]
     * @param  [array] $validate [key array yg akan divalidasi datanya]
     * @return Array [error] => bergantung key mana yang kosong
     */
    protected function checkIn($data, $validate):array
    {
        $error = [];
        foreach($validate as $valid){
            if(!isset($data[$valid]) && empty($data[$valid])){
                $error[$valid] = $valid.' cannot be null or empty value';
            }
        }

        return $error;
    }
}
