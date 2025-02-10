<?php

namespace App\Http\Controllers\Api;

use DB;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Model\Api\{Users, Charinfo, Logs, Items, Purchases, UserCounts, GuildRegion, GuildInfo,ItemLogs, ItemList, GMCommandLogs, MoneyNotifyLogs, UserInven };
use Illuminate\Database\QueryException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log as Logging;

class GameController extends Controller
{
    /**
     * ini adalah api khusus untuk game ECO
     * author: wavegame
     */

    /**
     * REGISTER
     *
     * Request:
     * {
     *    username : example,
     *    email : example@mail.com,
     *    password : example123,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function register(Request $request)
    {
        //check tipe request harus json
        if($request->isJson()){

            //ubah request json ke array
            $data = $request->input();

             /**
             * pengecekan param request apakah ada yang kosong atau belum di inisiasi
             * */
            $error = $this->checkIn($data, [
                 'username', 'email', 'password', 
            ]);

            //pengecekan error param
            if(count($error) > 0){
                //jika error nya di hitung lebih banyak dari 0
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                //jika error nya di hitung bernilai 0 selanjutnya check apakah username dan email telah terpakai
                    $user = Users::where('UserID', trim($data['username']))->orWhere('UserEmail', trim($data['email']))->first();
                    if(empty($user)){
                        //jika belum terpakai
                        try{
                            //membuat user baru
                            
                            //untuk event register per Juni 2022 jika ada valuenya
	                    	if(!empty($data['typeregister']))
	                    	{
	                    		$created = Users::create([
	                                'UserID'   => trim($data['username']),
	                                'UserPass'  => trim($data['password']),
	                                'UserEmail' => trim($data['email']),
	                                'UserAvailable' => 1,
	                                'UserPin' => trim($data['typeregister'])
	                            ]);
	                        }
	                    	else
	                    	{ // jika user mendaftar via register lama
	                    		$created = Users::create([
	                                'UserID'   => trim($data['username']),
	                                'UserPass'  => trim($data['password']),
	                                'UserEmail' => trim($data['email']),
	                                'UserAvailable' => 1
	                            ]);
	                    	}

                        }catch(QueryException $e){
                            return response()->json(['code' => 100, 'stat' => false, 'message' => 'registration failed, please try again'], 500);
                        }

                        //return response ke user bahwa registrasi berhasil
  					    return response()->json(['code' => 200, 'stat' => true, 'message' => 'registration success'], 200);
                        
                    }else{
                        //jika username atau email telah terpakai oleh user lain
                        return response()->json(['code' => 101, 'stat' => false, 'message' => 'user already exist'], 200);
                    }
            }
        }else{
            //jika tipe request bukan json
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

     /**
     * RESET PASSWORD
     *
     * Request:
     * {
     *    username : example,
     *    password : example123,
     *    ipaddr : 127.0.0.1
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function resetPassword(Request $request)
    {
        //check tipe request harus json
        if($request->isJson()){

            //ubah request json ke array
            $data = $request->input();
            $datalog = $request->input();
            /**
             * pengecekan param request apakah ada yang kosong atau belum di inisiasi
             * */
            $error = $this->checkIn($data, [
                'username', 'password' ,  'ipaddr'
            ]);

            //pengecekan error param
            if(count($error) > 0){

                //jika error nya di hitung lebih banyak dari 0
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                //jika error nya di hitung bernilai 0, selanjutnya check apakah user ada
                $user = Users::where('UserID', trim($data['username']))->where('UserBlock',0)->first();
                if(!empty($user)){
                    try{ 
                        if( trim($data['password']) == $user->password)
                        {
                            return response()->json(['code' => 110, 'stat' => false, 'message' => 'Password same as before, nothing updated'], 200);
                        }
                        //jika user ada maka ubah password user
                        $save = Users::where('UserID', trim($data['username']))->update([
                            'UserPass' => trim($data['password'])
                        ]);
                    }catch(QueryException $e){
                        //jika ada error saat mengubah password
                        Logging::error($e->getMessage());

                        try{
                            
                            //membuat log
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => null,
                                'method' => 'reset_password',
                                'data' => json_encode($datalog),
                                'err_response' => $e->getMessage(),
                                'ip_address' => trim($data['ipaddr']),
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            //jika gagal membuat log
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    //check apakah password user telah terubah
                    if($save){
                        //membuat log
                        Logs::create([
                            'username' => trim($data['username']),
                            'user_email' => null,
                            'method' => 'reset_password',
                            'data' => json_encode($datalog),
                            'err_response' => '200',
                            'ip_address' => trim($data['ipaddr']),
                            'created_at' => Date("Y-m-d H:i:s"),
                        ]);
						//check apakah akun game lebih dari 0
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Password reset success'], 200);
                        
                    }else{
                        return response()->json(['code' => 105, 'stat' => false, 'message' => 'Password reset failed, please try again'], 500);
                    }
                }else{
                    //untuk user dibanned tidak boleh reset password
                    $cekbanned = Users::where('UserID', trim($data['username']))->where('UserBlock',1)->first();
                    if(!empty($cekbanned))
                    {
                        //jika dia dibanned, tampilkan ke user
                        return response()->json(['code' => 111, 'stat' => false, 'message' => 'Password change/reset denied, Your account is suspended'], 200);
                    }
                    else
                    {
                        return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                    }
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

     /**
     * CHANGE PASSWORD
     *
     * Request:
     * {
     *    username : example,
     *    old_password : example123,
     *    new_password : example456,
     *    ipaddr  : 127.0.0.1
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function changePassword(Request $request)
    {
        if($request->isJson()){
            $data = $request->input();
            $datalog = $request->input();
            $error = $this->checkIn($data, [
                'username', 'new_password', 'old_password', 'ipaddr'
            ]);

            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                $user = Users::where('UserID', trim($data['username']))->where('UserPass', trim($data['old_password']))->where('UserBlock',0)->first();
                if(!empty($user)){
                    try{
                        if( trim($data['new_password']) == $user->password)
                        {
                            return response()->json(['code' => 110, 'stat' => false, 'message' => 'Password same as before, nothing updated'], 200);
                        }
                        $save = Users::where('UserID', trim($data['username']))->update([
                            'UserPass' => trim($data['new_password'])
                        ]);
                    }catch(QueryException $e){
                        Logging::error($e->getMessage());

                        try{
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => null,
                                'method' => 'change_password',
                                'data' => json_encode($datalog),
                                'err_response' => $e->getMessage(),
                                'ip_address' => trim($data['ipaddr']),
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    if($save){
                        //membuat log
                        Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => null,
                                'method' => 'change_password',
                                'data' => json_encode($datalog),
                                'err_response' => '200',
                                'ip_address' => trim($data['ipaddr']),
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        //return success to user
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Change password success'], 200);
                    }else{
                        return response()->json(['code' => 107, 'stat' => false, 'message' => 'Change password failed, please try again'], 500);
                    }
                }else{
                    //untuk user dibanned tidak boleh ubah password
                    $cekbanned = Users::where('UserID', trim($data['username']))->where('UserPass', trim($data['old_password']))->where('UserBlock',1)->first();
                    if(!empty($cekbanned))
                    {
                        //jika dia dibanned, tampilkan ke user
                        return response()->json(['code' => 111, 'stat' => false, 'message' => 'Password change/reset denied, Your account is suspended'], 200);
                    }
                    else
                    {
                        return response()->json(['code' => 108, 'stat' => false, 'message' => 'Account not found or incorrect old password'], 200);
                    }
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }


    /**
     * CHECK USER FOR WEBSHOP RAN LOGIN
     *
     * Request:
     * {
     *    username : example,
     *    password : example123
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function checkUser(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username','password'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                $account = Users::where('UserID', trim($data['username']))->where('UserPass', trim($data['password']))->first();
                if (!empty($account)) 
                {
                  // jika login benar
                   return response()->json(['code' => 200, 'stat' => true, 'message' => 'Account exist','user_email' => $account->UserEmail,'verified_date' => $account->CreateDate,'LP_register' => $account->UserPin], 200);

                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * CHECK USER FOR WEBSHOP REFERRAL JOIN EVENT
     *
     * Request:
     * {
     *    username : example,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function checkUserRegDate(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                $account = Users::where('UserID', trim($data['username']))->first();
                if (!empty($account)) 
                {
                  // jika login benar
                   return response()->json(['code' => 200, 'stat' => true, 'message' => 'Account exist','user_email' => $account->UserEmail,'verified_date' => $account->CreateDate,'LP_register' => $account->UserPin], 200);

                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

     /**
     * RESET PIN
     *
     * Request:
     * {
     *    username : example,
     *    email : example@gmail.com,
     *    ipaddr : 127.0.0.1
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function reset2ndPin(Request $request)
    {
        if($request->isJson()){
            $data = $request->input();
            $datalog = $request->input();
            $error = $this->checkIn($data, [
                'username','email','ipaddr'
            ]);

            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                $user = Users::where('UserID', trim($data['username']))->first();
                if(!empty($user)){
                    try{
                        
                        $save = Users::where('UserID', trim($data['username']))->update([
                           'IsUse2ndPass' => 2
                        ]);
                    }catch(QueryException $e){
                        Logging::error($e->getMessage());

                        try{
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => trim($data['email']),
                                'method' => 'reset_pin',
                                'data' => json_encode($datalog),
                                'err_response' => $e->getMessage(),
                                'ip_address' => trim($data['ipaddr']),
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    if($save){
                       Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => trim($data['email']),
                                'method' => 'reset_pin',
                                'data' => json_encode($datalog),
                                'err_response' => '200',
                                'ip_address' => trim($data['ipaddr']),
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        //return success to user
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Reset second pin success'], 200);
                    }else{
                        return response()->json(['code' => 109, 'stat' => false, 'message' => 'Reset second pin failed, please try again'], 500);
                    }
                }else{
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * ADD ITEM
     *
     * Request:
     * {
     *    itemmain : 111,
     *    itemsub : 100,
     *    itemname : potion,
     *    itemstat : 0/1, 0=show,1=hidden
     *    itemprice : 1000,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function addItem(Request $request)
    {
        //check tipe request harus json
        if($request->isJson()){

            //ubah request json ke array
            $data = $request->input();

             /**
             * pengecekan param request apakah ada yang kosong atau belum di inisiasi
             * */
            $error = $this->checkIn($data, [
                 'itemmain','itemsub', 'itemname', 'itemstat','itemprice', 
            ]);

            //pengecekan error param
            if(count($error) > 0){
                //jika error nya di hitung lebih banyak dari 0
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                //jika error nya di hitung bernilai 0 selanjutnya check apakah item sudah terinput
                    $item = Items::where('ItemMain', trim($data['itemmain']))->Where('ItemSub', trim($data['itemsub']))->Where('ItemCfg', null)->first();
                    if(empty($item)){
                        //jika belum ada
                        try{
                            $tglinput=Date("Y-m-d");
                            //membuat item baru
                            $created = Items::create([
                                'ItemMain'   => trim($data['itemmain']),
                                'ItemSub'  => trim($data['itemsub']),
                                'ItemName' => trim($data['itemname']),
                                'hidden' => trim($data['itemstat']),
                                'ItemPrice' => trim($data['itemprice']),
                                'Itemstock' => 9999,
                                'date' => $tglinput
                            ]);

                            $createditem = Items::where('ItemMain', trim($data['itemmain']))->Where('ItemSub', trim($data['itemsub']))->Where('ItemCfg', null)->first();

                        }catch(QueryException $e){
                            return response()->json(['code' => 113, 'stat' => false, 'message' => 'add item failed, please try again'], 500);
                        }

                        //return response ke user bahwa add item berhasil
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'add item success', 'ProdNum' => $createditem->ProductNum], 200);
                        
                    }else{
                        //jika username atau email telah terpakai oleh user lain
                        return response()->json(['code' => 114, 'stat' => false, 'message' => 'item already exist'], 200);
                    }
            }
        }else{
            //jika tipe request bukan json
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * EDIT ITEM
     *
     * Request:
     * {
     *    itemmain : 111,
     *    itemsub : 100,
     *    itemname : potion,
     *    itemstat : 0/1, 0=show,1=hidden
     *    itemprice : 1000,
     *    itemprodnum : 5,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function editItem(Request $request)
    {
        //check tipe request harus json
        if($request->isJson()){

            //ubah request json ke array
            $data = $request->input();

             /**
             * pengecekan param request apakah ada yang kosong atau belum di inisiasi
             * */
            $error = $this->checkIn($data, [
                 'itemmain','itemsub', 'itemname', 'itemstat','itemprice','itemprodnum' 
            ]);

            //pengecekan error param
            if(count($error) > 0){
                //jika error nya di hitung lebih banyak dari 0
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                //jika error nya di hitung bernilai 0 selanjutnya check apakah item dengan product num tersebut sudah terinput
                $item = Items::where('ProductNum', trim($data['itemprodnum']))->first();
                if(empty($item))
                {
                    // jika item belum ada    
                    return response()->json(['code' => 115, 'stat' => false, 'message' => 'item with that product number not found'], 200);   
                }
                else
                {
                    //jika item ada maka diupdate
                    try{
                        
                        $save = Items::where('ProductNum', trim($data['itemprodnum']))->update([
                           'ItemMain'   => trim($data['itemmain']),
                           'ItemSub'  => trim($data['itemsub']),
                           'ItemName' => trim($data['itemname']),
                           'hidden' => trim($data['itemstat']),
                           'ItemPrice' => trim($data['itemprice'])
                        ]);
                    }catch(QueryException $e){
                        Logging::error($e->getMessage());

                        try{
                            //catat di log kalau gagal, gagalnya apa
                            Logs::create([
                                'username' => 'staff',
                                'user_email' => 'staff@ranreunion.com',
                                'method' => 'edit_item',
                                'data' => json_encode($data),
                                'err_response' => $e->getMessage(),
                                'ip_address' => null,
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    if($save){
                        //catat di log bahwa edit item sukses
                       Logs::create([
                            'username' => 'staff',
                            'user_email' => 'staff@ranreunion.com',
                            'method' => 'edit_item',
                            'data' => json_encode($data),
                            'err_response' => '200',
                            'ip_address' => null,
                            'created_at' => Date("Y-m-d H:i:s"),
                        ]);
                        //return success to user
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Edit item success'], 200);
                    }else{
                        return response()->json(['code' => 116, 'stat' => false, 'message' => 'Edit item failed, please try again'], 500);
                    }

                }
            }
        }else{
            //jika tipe request bukan json
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * PURCHASE ITEM
     *
     * Request:
     * {
     *    username : example,
     *    itemprodnum : 5,
     *    purchaseprice : 100,
     * }  purchaseref : 1,
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function purchaseItem(Request $request)
    {
        //check tipe request harus json
        if($request->isJson()){

            //ubah request json ke array
            $data = $request->input();

             /**
             * pengecekan param request apakah ada yang kosong atau belum di inisiasi
             * */
            $error = $this->checkIn($data, [
                 'username','itemprodnum', 'purchaseprice' , 'purchaseref'
            ]);

            //pengecekan error param
            if(count($error) > 0)
            {
                //jika error nya di hitung lebih banyak dari 0
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                //jika error nya di hitung bernilai 0 selanjutnya check apakah ada pembelian untuk user dengan product num tersebut di tgl itu sudah terinput
                
                //cek dari inputan apakah user yg dikirimi memang ada?
                $account = Users::where('UserID', trim($data['username']))->first();
                if (empty($account)) 
                {
                  // jika user tidak ditemukan
                  return response()->json(['code' => 118, 'stat' => false, 'message' => 'The account that should received the item was not found'], 200);
                }

                //cek dari inputan apakah item yg dikirimkan ada?
                $item = Items::where('ProductNum', trim($data['itemprodnum']))->first();
                if(empty($item))
                {
                    // jika item belum ada    
                    return response()->json(['code' => 119, 'stat' => false, 'message' => 'The item with the product number that must be sent was not found'], 200);   
                }

                //entry ke bank sini
                try{
                    
                        $created = Purchases::create([
                            'UserUID'   => trim($data['username']),
                            'ProductNum'  => trim($data['itemprodnum']),
                            'PurPrice' => trim($data['purchaseprice'    ]),
                            'PurIDRef' => trim($data['purchaseref']),
                            'PurFlag' => 0
                        ]);
                    }
                    catch(QueryException $e)
                    {
                        Logging::error($e->getMessage());

                        try{
                            //catat di log kalau gagal, gagalnya apa
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => '',
                                'method' => 'purchase_item',
                                'data' => json_encode($data),
                                'err_response' => $e->getMessage(),
                                'ip_address' => null,
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    //return response ke user bahwa transaksi item berhasil
                    return response()->json(['code' => 200, 'stat' => true, 'message' => 'entry purchase item success'], 200);
               
            }
        }else{
            //jika tipe request bukan json
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Get Character from UserID, CHECK USER CHAR FOR WEBSHOP RAN
     *
     * Request:
     * {
     *    username : example,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function getCharacter(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                $account = Users::where('UserID', trim($data['username']))->first();
                if (!empty($account)) 
                {
                     // jika akun ditemukan
                     $resp = CharInfo::where('ChaDeleted', 0)
                    ->select('ChaName','ChaLevel','ChaMoney','ChaSchool','ChaGuName','ContributionPoint')
                    ->where('UserNum', $account->UserNum)
                    ->where('ChaDeleted', 0)
                    ->orderBy('UserNum', 'ASC')
                    ->take(100)
                    ->get();
                    if(count($resp)==0)
                    {
                        // akun belum mempunyai char
                        return response()->json(['code' => 117, 'stat' => false, 'message' => 'This account dont have char yet'], 200);
                    }
                    else
                    { // sudah mempunyai char
                        $resp = json_encode($resp);
                        return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                    }
                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Get Character Basic Information from UserID / Email or CharName FOR WEBSHOP RAN
     *
     * Request:
     * {
     *    paramtype : charname,
     *    paramvalue : example
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     userID : player_username,
     *     errors : error (if bad request)
     * }
     */
    public function playerSearch(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                 'paramtype','paramvalue'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {	
            	if($data['paramtype']=='email')
            	{
            		$account = Users::where('UserEmail', trim($data['paramvalue']))->first();
	                if (!empty($account)) 
                    {

                        $datachar = CharInfo::leftJoin('guildinfo', function($join) {
                          $join->on('ChaInfo.GuNum', '=', 'GuildInfo.GuNum');
                        })
                        ->select('ChaInfo.ChaName','ChaInfo.ChaLevel','ChaInfo.ChaSchool','ChaInfo.ChaClass','ChaInfo.ChaMoney','ChaInfo.ChaOnline',
                            'ChaInfo.ChaPointNotRefundable','ChaInfo.ChaPointRefundable','ChaInfo.ChaCreateDate','ChaInfo.GuNum','GuildInfo.GuName')
                        ->where('UserNum', $account->UserNum)
                        ->where('ChaDeleted', 0)
                        ->get();

                        $goldlockeraccount = UserInven::select('UserMoney')
                        ->where('UserNum', $account->UserNum)->first();

                        if(count($datachar)==0)
                        {
                            // akun belum mempunyai char
                            return response()->json(['code' => 117, 'stat' => false, 'message' => 'This account dont have char yet'], 200);
                        }
                        else
                        { // sudah mempunyai char
                            $datachar = json_encode($datachar);
                            return response()->json(['code' => 200, 'stat' => true, 'message' => $datachar, 'goldlockeraccount' => $goldlockeraccount], 200);
                        }
                    } else {
                        // akun tidak ditemukan
                        return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                    }
            	}
            	else if($data['paramtype']=='username')
            	{
            		$account = Users::where('UserID', trim($data['paramvalue']))->first();
	                if (!empty($account)) 
	                {

                        $datachar = CharInfo::leftJoin('guildinfo', function($join) {
                          $join->on('ChaInfo.GuNum', '=', 'GuildInfo.GuNum');
                        })
                        ->select('ChaInfo.ChaName','ChaInfo.ChaLevel','ChaInfo.ChaSchool','ChaInfo.ChaClass','ChaInfo.ChaMoney','ChaInfo.ChaOnline',
                            'ChaInfo.ChaPointNotRefundable','ChaInfo.ChaPointRefundable','ChaInfo.ChaCreateDate','ChaInfo.GuNum','GuildInfo.GuName')
                        ->where('UserNum', $account->UserNum)
                        ->where('ChaDeleted', 0)
                        ->get();

                        $goldlockeraccount = UserInven::select('UserMoney')
                        ->where('UserNum', $account->UserNum)->first();

	                    if(count($datachar)==0)
	                    {
	                        // akun belum mempunyai char
	                        return response()->json(['code' => 117, 'stat' => false, 'message' => 'This account dont have char yet'], 200);
	                    }
	                    else
	                    { // sudah mempunyai char
	                        $datachar = json_encode($datachar);
	                        return response()->json(['code' => 200, 'stat' => true, 'message' => $datachar, 'goldlockeraccount' => $goldlockeraccount], 200);
	                    }
	                } else {
	                    // akun tidak ditemukan
	                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
	                }
            	}
            	else if($data['paramtype']=='charname')
            	{
            		// cari charnamenya ada atau tidak
            		$characcount = CharInfo::where('ChaName', trim($data['paramvalue']))->where('ChaDeleted', 0)->first();
            		if (!empty($characcount)) // jika ada
	                {
	                	//cari gsuserinfo based userid
	                	$account = Users::where('UserNum', $characcount->UserNum)->first();
	                	//cari data char lainnya
	                    $datachar = CharInfo::leftJoin('guildinfo', function($join) {
                          $join->on('ChaInfo.GuNum', '=', 'GuildInfo.GuNum');
                        })
                        ->select('ChaInfo.ChaName','ChaInfo.ChaLevel','ChaInfo.ChaSchool','ChaInfo.ChaClass','ChaInfo.ChaMoney','ChaInfo.ChaOnline',
                            'ChaInfo.ChaPointNotRefundable','ChaInfo.ChaPointRefundable','ChaInfo.ChaCreateDate','ChaInfo.GuNum','GuildInfo.GuName')
                        ->where('UserNum', $characcount->UserNum)
                        ->where('ChaDeleted', 0)
                        ->get();

                        $goldlockeraccount = UserInven::select('UserMoney')
                        ->where('UserNum', $account->UserNum)->first();

                        // ambil semua data char user itu
                        $datachar = json_encode($datachar);
                        return response()->json(['code' => 200, 'stat' => true, 'message' => $datachar, 'userID' => $account->UserID, 'goldlockeraccount' => $goldlockeraccount], 200);

	                } else { // jika tidak ada
	                    // beri pesan error char tidak ditemukan
	                    return response()->json(['code' => 123, 'stat' => false, 'message' => 'Charname not found or maybe have been deleted'], 200);
	                } 
            	}  
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Guild Search
     *
     * Request:
     * {
     *    guildid : 1,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function guildSearch(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'guildid'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                $guildexist = GuildInfo::where('GuNum', trim($data['guildid']))->first();
                if (!empty($guildexist)) 
                {
                    // jika guild ditemukan
                    $dataguild = DB::table('RanGameS1.dbo.GuildInfo AS a')
                    ->select('a.GuNum','a.ChaNum','b.ChaName as GuildLeader', 'a.GuDeputy', 'c.ChaName as GuildDeputy', 'a.GuName','a.GuMoney AS GuildLockerMoney','a.GuIncomeMoney AS GuildTaxIncome')
                    ->leftJoin('RanGameS1.dbo.ChaInfo AS b','a.ChaNum','=','b.ChaNum')
                    ->leftJoin('RanGameS1.dbo.ChaInfo AS c','a.GuDeputy','=','c.ChaNum')
                    ->where('a.GuNum', $data['guildid'])
                    ->get();

                    $dataguild = json_encode($dataguild);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $dataguild], 200);
                } else {
                    // guild tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Guild not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Item Search from inventory player
     *
     * Request:
     * {
     *    mid : 0001,
     *    sid : 0001,
     *    charnm : 'char name'
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function itemSearch(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'mid','sid'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                // $itemexist = DB::select('select top 3 chanum,convert(nvarchar(50), ItemUUID) as ItemUUID  from RanGameS1.dbo.Item where itemmid=83 and itemsid=1');
                $itemexist = DB::select('select top 3 chanum from RanGameS1.dbo.Item 
                    where itemmid='.$data['mid'].' and itemsid='.$data['sid'].'');
                if (!empty($itemexist)) 
                {
                    
                    if(empty($data['charnm']))
                    {
                        // jika param charnm tidak ada maka minimal param mid dan sid harus diisi
                        $dataitem = DB::select('Select top 100 convert(nvarchar(50), a.ItemUUID) as ItemUUID,b.ItemName,a.ItemMID as ItemMasterID,a.itemSID as ItemSubID,a.ItemCreateDate,a.ItemMakeType,c.ChaName AS CharName,a.InvenType 
                            FROM RanGameS1.dbo.Item AS a
                            LEFT JOIN RanGameS1.dbo.ItemList AS b
                               ON a.ItemMID=b.ItemMain AND a.ItemSID=b.ItemSub
                            LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                               ON a.ChaNum=c.ChaNum
                            WHERE a.ItemMID='.$data['mid'].' and a.itemSID='.$data['sid'].'
                            ORDER BY a.ItemCreateDate');

                    }
                    else
                    {
                        // jika param charnm ada
                        $dataitem = DB::select("Select top 100 convert(nvarchar(50), a.ItemUUID) as ItemUUID,b.ItemName,a.ItemMID as ItemMasterID,a.itemSID as ItemSubID,a.ItemCreateDate,a.ItemMakeType,c.ChaName AS CharName,a.InvenType 
                        FROM RanGameS1.dbo.Item AS a
                        LEFT JOIN RanGameS1.dbo.ItemList AS b
                           ON a.ItemMID=b.ItemMain AND a.ItemSID=b.ItemSub
                        LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                           ON a.ChaNum=c.ChaNum
                        WHERE a.ItemMID=".$data['mid']." and a.itemSID=".$data['sid']." and c.ChaName like '%".$data['charnm']."%'
                        ORDER BY a.ItemCreateDate");

                    }

                    $dataitem = json_encode($dataitem);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $dataitem], 200);
                } else {
                    // item tidak ditemukan alias token invalid
                    return response()->json(['code' => 125, 'stat' => false, 'message' => 'Item not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Banned UserID
     *
     * Request:
     * {
     *    username : example,
     *    action : blacklist/whitelist,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function bannedUser(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username','action','enddate'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                $account = Users::where('UserID', trim($data['username']))->first();
                if (!empty($account)) 
                {
                     // jika akun ditemukan
                     try{

                        if(trim($data['action'])=="blacklist")
                        {
                            $save = Users::where('UserID', trim($data['username']))->update([
                               'UserBlock' => 1,
                               'UserBlockDate' => trim($data['enddate']),
                            ]);
                        }
                        else if(trim($data['action'])=="whitelist")
                        {
                            $save = Users::where('UserID', trim($data['username']))->update([
                               'UserBlock' => 0,
                               'UserBlockDate' => '1970-02-01 00:00:00',
                            ]);
                        }
                        else
                        {
                            return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
                        }
                        
                    }catch(QueryException $e){
                        Logging::error($e->getMessage());

                        try{
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => null,
                                'method' => 'banned_user',
                                'data' => json_encode($data),
                                'err_response' => $e->getMessage(),
                                'ip_address' => null,
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    if($save){
                        //return success to admin
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Blacklist/Whitelist user success'], 200);
                    }else{
                        return response()->json(['code' => 120, 'stat' => false, 'message' => 'Blacklist/Whitelist user failed, please try again'], 500);
                    }
                    
                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Banned chat UserID
     *
     * Request:
     * {
     *    username : example,
     *    action : blacklist/whitelist,
     *	  startdate : YYYY-mm-dd HH:ii:ss
     *	  enddate : YYYY-mm-dd HH:ii:ss
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function bannedChat(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username','action','enddate'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                $account = Users::where('UserID', trim($data['username']))->first();
                if (!empty($account)) 
                {
                     // jika akun ditemukan
                     try{

                        if(trim($data['action'])=="blacklist")
                        {
                            $save = Users::where('UserID', trim($data['username']))->update([
                               'ChatBlockDate' => trim($data['enddate']),
                            ]);
                        }
                        else if(trim($data['action'])=="whitelist")
                        {
                            $save = Users::where('UserID', trim($data['username']))->update([
                               'ChatBlockDate' => '1970-02-01 00:00:00',
                            ]);
                        }
                        else
                        {
                            return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
                        }
                        
                    }catch(QueryException $e){
                        Logging::error($e->getMessage());

                        try{
                            Logs::create([
                                'username' => trim($data['username']),
                                'user_email' => null,
                                'method' => 'banned_chat',
                                'data' => json_encode($data),
                                'err_response' => $e->getMessage(),
                                'ip_address' => null,
                                'created_at' => Date("Y-m-d H:i:s"),
                            ]);
                        }catch(QueryException $q){
                            Logging::error($q->getMessage());
                        }

                        return response()->json(['code' => 104, 'stat' => false, 'message' => 'A system error has occurred, please try again'], 500);
                    }

                    if($save){
                        //return success to admin
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Blacklist/Whitelist chat user success'], 200);
                    }else{
                        return response()->json(['code' => 121, 'stat' => false, 'message' => 'Blacklist/Whitelist chat user failed, please try again'], 500);
                    }
                    
                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }


    /**
     * Get Game CCU
     *
     * Request:
     * {
     *    inputdate : 2021-01-01 
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function getGameCCU(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'inputdate'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                // hitung jml user online saat itu
                 $resp = UserCounts::whereDate('InsertionTime', '=', trim($data['inputdate']))
                    ->select('PlayerCount','InsertionTime')
                    ->orderBy('InsertionTime', 'ASC')
                    ->get();
                // sudah mempunyai char
                $resp = json_encode($resp);
                return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
            }      
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Search Item Status
     *
     * Request:
     * {
     *    username : example,
     *    itemprodnum : 1,
     *    purchaseref : TRxxxx / Event name,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function searchItemStat(Request $request)
    {
        if($request->isJson())
        {
            $data = $request->input();

            $error = $this->checkIn($data, [
                'username','itemprodnum','purchaseref'
            ]);
            
            if(count($error) > 0)
            {
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }
            else
            {
                $item = Purchases::where('ProductNum', trim($data['itemprodnum']))->select('PurFlag','PurChgDate')->where('PurIDRef', trim($data['purchaseref']))->where('UserUID', trim($data['username']))->first();
                if (!empty($item)) 
                {
                     // jika item ditemukan
                     $item = json_encode($item);
		   			 return response()->json(['code' => 200, 'stat' => true, 'message' => $item], 200);    
                } else {
                    // item tidak ditemukan
                    return response()->json(['code' => 122, 'stat' => false, 'message' => 'Item with that Purchase ID and User info not found'], 200);
                } 
                       
            }
        }
        else
        {
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Leaderboard IN SERVER Game
     *
     * Request:
     * {
     *    criteria : 'level/cp/guild',
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function leaderboard(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'criteria'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                if($data['criteria']=='clubbattle')
                {
                    // utnuk kategori Club Battle
                    $resp = GuildRegion::select('RegionID','guildinfo.GuName as GuildName','RegionTax')
                    ->join('guildinfo', "guildinfo.GuNum", "=", "GuildRegion.GuNum")
                    ->orderBy('RegionID', 'ASC')
                    ->get();
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingall')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount ,a.ChaExp as ChaEXP
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney, a.ChaExp
                        Order by a.ChaLevel desc,a.ChaExp desc');
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingsg')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount 
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0 and a.ChaSchool=0
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney,a.ChaExp
                        Order by a.ChaLevel desc,a.ChaExp desc');
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingmp')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount 
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0 and a.ChaSchool=1
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney,a.ChaExp
                        Order by a.ChaLevel desc,a.ChaExp desc');
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingphx')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount 
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0 and a.ChaSchool=2
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney,a.ChaExp
                        Order by a.ChaLevel desc,a.ChaExp desc');
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingrich')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount 
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney
                        Order by a.ChaMoney desc');

                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='playerrankingcp')
                {
                    $resp = DB::select('Select top 50 a.ChaNum as CharNum,a.ChaName as CharName,a.ChaOnline as CharOnline,a.ChaSchool as CharSchool,a.ChaClass as CharClass,b.GuName as GuildName,a.ChaLevel as CharLevel,a.ContributionPoint as CharContribPoint, 
                        a.ChaMoney as CharMoney, sum(c.ChaKill) as KillCount,sum(c.ChaDead) as DeadCount 
                        FROM RanGameS1.dbo.ChaInfo AS a
                        LEFT JOIN RanGameS1.dbo.GuildInfo AS b
                            ON b.GuNum=a.GuNum
                        LEFT JOIN RanLogS1.dbo.LogKillDead AS c
                            ON c.chanum=a.chanum
                        WHERE a.ChaDeleted=0
                        GROUP by a.ChaNum,a.ChaName,a.ChaOnline,a.ChaSchool,a.ChaClass,b.GuName,a.ChaLevel,a.ContributionPoint, a.ChaMoney
                        Order by a.ContributionPoint desc');

                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                if($data['criteria']=='guildranking')
                {
                    // untuk guild ranking hanya sebagai informasi
                    $resp = GuildInfo::select('GuildInfo.GuNum as GuildNum','GuildInfo.GuName as GuildName','ChaInfo.ChaNum as CharNum','ChaInfo.ChaName as CharName','ChaInfo.ChaSchool as CharSchool')
                    ->join('ChaInfo', "ChaInfo.chanum", "=", "GuildInfo.chanum")
                    ->get();
                    $resp = json_encode($resp);
                    return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                }
                else
                {
                    // kriteria ini tidak ditemukan 
                    return response()->json(['code' => 112, 'stat' => false, 'message' => 'Leaderboard criteria not found'], 200);
                }           
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * CHECK USER FROM THEIR EMAIL
     *
     * Request:
     * {
     *    email : example@gmail.com,
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function checkUsrFromEmail(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'email'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                $account = Users::select('UserNum', 'UserID', 'UserAvailable', 'UserEmail')->where('UserEmail', 'LIKE','%'.$data['email'].'%')->first();
                if (!empty($account)) 
                {
                  // jika login benar
                   return response()->json(['code' => 200, 'stat' => true, 'message' => 'Account exist','user_data' => json_encode($account)], 200);

                } else {
                    // akun tidak ditemukan
                    return response()->json(['code' => 106, 'stat' => false, 'message' => 'Account not found'], 200);
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Item Log Report IN SERVER Game
     *
     * Request:
     * {
     *    mid : 83,
     *    sid : 1,
     *    itemuuid : "D73A2E6C-04C4-11EC-90EF-8446C8A2AB16",
     *    charnmfrom : "char name from",
     *    charnamto : "char name to",
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function itemlogreport(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'mid','sid','itemuuid'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
               
                //cek dulu apa item sid dan mid ini ada di tabel itemlog
                $itemlogexist = DB::select('select top 3 exchangenum from RanLogS1.dbo.ItemLog 
                    where nidmain='.$data['mid'].' and nidsub='.$data['sid'].'');
                if (!empty($itemlogexist)) 
                {
                    // jika param charnmfrom dan charnmto tidak ada maka minimal param mid dan sid harus diisi   
                    if(empty($data['charnmfrom']) && empty($data['charnmto']))
                    {
                        if(empty($data['itemuuid']))
                        {
                            // hanya mid dan sid saja tanpa uuid dan yang lain
                            $dataitem = DB::select('Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                FROM RanLogS1.dbo.ItemLog AS a
                                LEFT JOIN RanGameS1.dbo.ItemList AS b
                                   ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                   ON a.ItemFrom=c.ChaNum
                                LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                   ON a.ItemTo=d.ChaNum
                                WHERE a.NIDMain='.$data['mid'].' and a.NIDSub='.$data['sid'].'
                                ORDER BY a.ExchangeNum');
                        }
                        else
                        {   
                            //sid, mid dan uuid ada

                            //base64 decode dulu data uuid yg dikirimkan
                            $itemuuid=base64_decode($data['itemuuid']);
                            $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag
                                FROM RanLogS1.dbo.ItemLog AS a
                                LEFT JOIN RanGameS1.dbo.ItemList AS b
                                   ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                   ON a.ItemFrom=c.ChaNum
                                LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                   ON a.ItemTo=d.ChaNum
                                WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and convert(nvarchar(50), ItemUUID)='".$itemuuid."'
                                ORDER BY a.ExchangeNum");
                        }
                        

                       $dataitem = json_encode($dataitem);
                        return response()->json(['code' => 200, 'stat' => true, 'message' => $dataitem], 200);
                    }
                    else
                    {
                        if(!empty($data['charnmfrom']) && !empty($data['charnmto']))
                        {  
                            //jika charnamefrom dan charnameto ada
                            if(empty($data['itemuuid']))
                            {
                                // tanpa data uuid
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and c.ChaName like '%".$data['charnmfrom']."%' and d.ChaName like '%".$data['charnmto']."%'
                                    ORDER BY a.ExchangeNum");
                            }
                            else
                            {
                                //base64 decode dulu data uuid yg dikirimkan
                                $itemuuid=base64_decode($data['itemuuid']);
                            
                                // param charnamefrom,charnameto , sid ,mid, dan uuid
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and c.ChaName like '%".$data['charnmfrom']."%' and d.ChaName like '%".$data['charnmto']."%'
                                    and convert(nvarchar(50), ItemUUID)='".$itemuuid."'
                                    ORDER BY a.ExchangeNum");
                            } 
                            

                            $dataitem = json_encode($dataitem);
                            return response()->json(['code' => 200, 'stat' => true, 'message' => $dataitem], 200);
                        }
                        if(!empty($data['charnmfrom']))
                        {
                            //jika charnamefrom ada dan charnameto tidak ada
                            if(empty($data['itemuuid']))
                            {
                                 // jika param charnmfrom ada dan charnmto tidak ada, sid dan mid pasti ada 
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and c.ChaName like '%".$data['charnmfrom']."%'
                                    ORDER BY a.ExchangeNum");
                            }
                            else
                            {
                                //base64 decode dulu data uuid yg dikirimkan
                                $itemuuid=base64_decode($data['itemuuid']);

                                //param charnmfrom ada dan charnmto tidak ada. uuid, sid dan mid ada
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and c.ChaName like '%".$data['charnmfrom']."%'
                                    and convert(nvarchar(50), ItemUUID)='".$itemuuid."'
                                    ORDER BY a.ExchangeNum");

                            }
                           
                            
                            $dataitem = json_encode($dataitem);
                            return response()->json(['code' => 200, 'stat' => true, 'message' => $dataitem], 200);  
                        }
                        elseif(!empty($data['charnmto']))
                        {
                            //jika charnamefrom tidak ada dan charnameto ada
                            if(empty($data['itemuuid']))
                            {
                                // jika param charnmfrom tidak ada dan charnmto ada
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and d.ChaName like '%".$data['charnmto']."%'
                                    ORDER BY a.ExchangeNum");
                            }
                            else
                            {
                                //base64 decode dulu data uuid yg dikirimkan
                                $itemuuid=base64_decode($data['itemuuid']);

                                // jika param charnmfrom tidak ada dan charnmto ada
                                $dataitem = DB::select("Select top 500 a.NIDMain as ItemMasterID,a.NIDSub as ItemSubID,b.ItemName,convert(nvarchar(50), a.ItemUUID) as ItemUUID,a.ItemFrom,c.ChaName AS CharNameFrom,a.ItemTo,d.ChaName AS CharNameTo,a.ExchangeDate, a.ExchangeFlag 
                                    FROM RanLogS1.dbo.ItemLog AS a
                                    LEFT JOIN RanGameS1.dbo.ItemList AS b
                                       ON a.NIDMain=b.ItemMain AND a.NIDSub=b.ItemSub
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS c
                                       ON a.ItemFrom=c.ChaNum
                                    LEFT JOIN RanGameS1.dbo.ChaInfo AS d
                                       ON a.ItemTo=d.ChaNum
                                    WHERE a.NIDMain=".$data['mid']." and a.NIDSub=".$data['sid']." and d.ChaName like '%".$data['charnmto']."%'
                                    and convert(nvarchar(50), ItemUUID)='".$itemuuid."'
                                    ORDER BY a.ExchangeNum");
                            }
                            
                            $dataitem = json_encode($dataitem);
                            return response()->json(['code' => 200, 'stat' => true, 'message' => $dataitem], 200);
                        }
                    }
                    
                } else {
                    // akun tidak ditemukan alias token invalid
                    return response()->json(['code' => 125, 'stat' => false, 'message' => 'Item not found'], 200);
                } 
                           
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * GM Command Log Report IN SERVER Game
     *
     * Request:
     * {
     *    charname : test.
     *    startdate : ""/ 2022-01-01 00:00:00, time for start date must start from 00:00:00
     *    enddate : ""/ 2022-01-01 23:59:59, time for end date must set on 23:59:59
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function gmcommandreport(Request $request){
        if($request->isJson()){
            $data = $request->input();
            
            //cek jika startdate diisi, enddate tidak boleh kosong dan sebaliknya
            if(empty($data['startdate']) && !empty($data['enddate']))
    		{
    			return response()->json(['code' => 103, 'stat' => false, 'message' => 'All start and end date must be filled'], 400);
    		}
    		if(empty($data['enddate']) && !empty($data['startdate']))
    		{
    			return response()->json(['code' => 103, 'stat' => false, 'message' => 'All start and end date must be filled'], 400);
    		}

            if(!empty($data['charname']))
            {
            	if(!empty($data['startdate']))
            	{
            		// ambil 20 data dengan filter charname dan between startdate to enddate
                    $resp = GMCommandLogs::select('Seq','ci.ChaName','Command','Param','ExecuteDate')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogGmCommand.ChaNum", "=", "ci.ChaNum")
                    ->where('ci.ChaName', trim($data['charname']))
                    ->whereBetween('ExecuteDate', [$data['startdate'],$data['enddate']])
                    ->orderBy('Seq', 'DESC')
                    ->take(20)
                    ->get();
            	}
            	else
            	{
            		// ambil 20 data dengan filter charname saja
                    $resp = GMCommandLogs::select('Seq','ci.ChaName','Command','Param','ExecuteDate')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogGmCommand.ChaNum", "=", "ci.ChaNum")
                    ->where('ci.ChaName', trim($data['charname']))
                    ->orderBy('Seq', 'DESC')
                    ->take(20)
                    ->get();
                }
            }
            else
            {
                // jika tidak memakai filter charname, cek dulu apakah memakai filter between startdate to enddate
                if(!empty($data['startdate']))
            	{
            		// ambil 20 data dengan filter between startdate to enddate
                    $resp = GMCommandLogs::select('Seq','ci.ChaName','Command','Param','ExecuteDate')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogGmCommand.ChaNum", "=", "ci.ChaNum")
                    ->whereBetween('ExecuteDate', [$data['startdate'],$data['enddate']])
                    ->orderBy('Seq', 'DESC')
                    ->take(20)
                    ->get();
            	}
            	else
            	{
            		// ambil 20 data tdak memakai filter
                    $resp = GMCommandLogs::select('Seq','ci.ChaName','Command','Param','ExecuteDate')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogGmCommand.ChaNum", "=", "ci.ChaNum")
                    ->orderBy('Seq', 'DESC')
                    ->take(20)
                    ->get();	
            	}
            }
            
            $resp = json_encode($resp);
            return response()->json(['code' => 200, 'stat' => true, 'message' => $resp], 200);
                  
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * Money Notify Log Report IN SERVER Game
     *
     * Request:
     * {
     *    charname : test.
     *    startdate : ""/ 2022-01-01 00:00:00, time for start date must start from 00:00:00
     *    enddate : ""/ 2022-01-01 23:59:59, time for end date must set on 23:59:59
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function moneylogreport(Request $request){
        if($request->isJson()){
            $data = $request->input();
            
            //cek jika startdate diisi, enddate tidak boleh kosong dan sebaliknya
            if(empty($data['startdate']) && !empty($data['enddate']))
    		{
    			return response()->json(['code' => 103, 'stat' => false, 'message' => 'All start and end date must be filled'], 400);
    		}
    		if(empty($data['enddate']) && !empty($data['startdate']))
    		{
    			return response()->json(['code' => 103, 'stat' => false, 'message' => 'All start and end date must be filled'], 400);
    		}

            if(!empty($data['charname']))
            {
            	if(!empty($data['startdate']))
            	{
            		// ambil data dengan filter charname dan between startdate to enddate
                    $resp = MoneyNotifyLogs::select('Seq','ci.ChaName','ChangeDate',DB::raw('newmoney-oldmoney as  moneyvalue'),'cause')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogMoneyNotify.ChaNum", "=", "ci.ChaNum")
                    ->where('ci.ChaName', trim($data['charname']))
                    ->whereBetween('ChangeDate', [$data['startdate'],$data['enddate']])
                    ->orderBy('Seq', 'DESC')
                    ->take(500)
                    ->get();
            	}
            	else
            	{
            		// ambil data dengan filter charname saja
                    $resp = MoneyNotifyLogs::select('Seq','ci.ChaName','ChangeDate',DB::raw('newmoney-oldmoney as  moneyvalue'),'cause')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogMoneyNotify.ChaNum", "=", "ci.ChaNum")
                    ->where('ci.ChaName', trim($data['charname']))
                    ->orderBy('Seq', 'DESC')
                    ->take(500)
                    ->get();
                }
            }
            else
            {
                // jika tidak memakai filter charname, cek dulu apakah memakai filter between startdate to enddate
                if(!empty($data['startdate']))
            	{
            		// ambil data dengan filter between startdate to enddate
                    $resp = MoneyNotifyLogs::select('Seq','ci.ChaName','ChangeDate',DB::raw('newmoney-oldmoney as  moneyvalue'),'cause')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogMoneyNotify.ChaNum", "=", "ci.ChaNum")
                    ->whereBetween('ChangeDate', [$data['startdate'],$data['enddate']])
                    ->orderBy('Seq', 'DESC')
                    ->take(500)
                    ->get();
            	}
            	else
            	{
            		//jika user tidak memasukkan filter tgl dan charname maka data hanya akan diambil pada bulan berjalan
            		$nowdate=Date("Y-m")."-01 00:00:00";
            		$finishdate=Date("Y-m-t")." 23:59:59";
            		// ambil data tdak memakai filter tgl default
                    $resp = MoneyNotifyLogs::select('Seq','ci.ChaName','ChangeDate',DB::raw('newmoney-oldmoney as  moneyvalue'),'cause')
                    ->join(env('DB_DATABASE_THIRD').'.dbo.ChaInfo as ci', env('DB_DATABASE_SIX').".dbo.LogMoneyNotify.ChaNum", "=", "ci.ChaNum")
                    ->where('ci.ChaName', trim($data['charname']))
                    ->whereBetween('ChangeDate', [$nowdate,$finishdate])
                    ->orderBy('Seq', 'DESC')
                    ->take(500)
                    ->get();	
            	}
            }
            
            //ambil data jml smua gold char
            $goldchar = CharInfo::select(DB::raw('sum(ChaMoney) as  goldchar'))
                    ->get();

            //ambil data jml smua gold guild
            $goldguild = GuildInfo::select(DB::raw('sum(GuMoney+GuIncomeMoney) as  goldguild'))
                    ->get();

            //ambil data jml smua locker gold
            $goldlocker = UserInven::select(DB::raw('sum(UserMoney) as  goldlocker'))
                    ->get();

            $resp = json_encode($resp);
            return response()->json(['code' => 200, 'stat' => true, 'message' => $resp, 'goldchar' => $goldchar[0]["goldchar"], 'goldguild' => $goldguild[0]["goldguild"], 'goldlocker' => $goldlocker[0]["goldlocker"]], 200);
                  
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

    /**
     * PURCHASE WITH CONTRIBUTION POINT
     *
     * Request:
     * {
     *    charname : char name,
     *    amount : 100
     * }
     *
     * Response:
     * {
     *     code : xxx,
     *     stat : true / false,
     *     message : this is example,
     *     errors : error (if bad request)
     * }
     */
    public function purchaseWithCP(Request $request){
        if($request->isJson()){
            $data = $request->input();

            $error = $this->checkIn($data, [
                'charname','amount'
            ]);
            
            if(count($error) > 0){
                return response()->json(['code' => 103, 'stat' => false, 'message' => 'Bad request parameter or empty parameter', 'errors' => $error], 400);
            }else{
                //cek apa charname yang disebut ada dan belum dihapus
                $charexist = Charinfo::select('ChaNum')->where('ChaName', $data['charname'])->where('ChaDeleted',0)->first();
                if (!empty($charexist)) 
                {
                  // jika char ada dan tidak dihapus
                    $resp = CharInfo::where('ChaName', $data['charname'])->where('ChaDeleted',0)
                    ->select('ChaNum','UserNum','ChaName','ChaOnline','ContributionPoint')
                    ->first();

                    //cari gsuserinfo based userid
                    $account = Users::where('UserNum', $resp->UserNum)->first();

                    // jika char user masih online
                    if($resp->ChaOnline==1)
                    {
                        return response()->json(['code' => 126, 'stat' => false, 'message' => 'Char still online, please log out from the game'], 200);
                    }
                    // jika char user masih online
                    if($data['amount']<=0)
                    {
                        return response()->json(['code' => 130, 'stat' => false, 'message' => 'Amount must bigger than zero'], 200);
                    }
                    // cek apakah saldo si char cukup
                    if($resp->ContributionPoint < $data['amount'])
                    {
                        return response()->json(['code' => 127, 'stat' => false, 'message' => 'Contribution point balance is not enough'], 200);
                    }
                    // jika char dan accountnya sudah offline maka didebet
                    if($resp->ChaOnline==0 && $account->UserLoginState==0)
                    {
                        $sisacp= $resp->ContributionPoint - $data['amount'];
                        $updatecp = CharInfo::where('ChaNum', $resp->ChaNum)->update([
                           'ContributionPoint' => $sisacp,
                        ]);
                        return response()->json(['code' => 200, 'stat' => true, 'message' => 'Contribution point deduction success'], 200);
                    }
                    else
                    {
                        return response()->json(['code' => 129, 'stat' => false, 'message' => 'Char/Account still online, please log out from the game'], 200);
                    }

                } else {
                    // char tidak ditemukan atau sudah dihapus
                    return response()->json(['code' => 128, 'stat' => false, 'message' => 'Char not found or have been deleted'], 200);
                }
            }
        }else{
            return response()->json(['code' => 102, 'stat' => false, 'message' => 'is an invalid request type'], 400);
        }
    }

}
