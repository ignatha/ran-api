<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//contoh group route
Route::group(['prefix' => 'v1','middleware' => ['ranreauth']], function () {
     Route::post('register', 'Api\GameController@register');
     Route::post('reset_password', 'Api\GameController@resetPassword');
     Route::post('change_password', 'Api\GameController@changePassword');
     Route::post('check_user', 'Api\GameController@checkUser');
     Route::post('reset_pin', 'Api\GameController@reset2ndPin');
     Route::post('get_leaderboard', 'Api\GameController@leaderboard');
     Route::post('add_item', 'Api\GameController@addItem');
     Route::post('edit_item', 'Api\GameController@editItem');
     Route::post('purchase_item', 'Api\GameController@purchaseItem');
     Route::post('get_char', 'Api\GameController@getCharacter');
     Route::post('banned_user', 'Api\GameController@bannedUser');
     Route::post('banned_chat', 'Api\GameController@bannedChat');
     Route::post('get_ccu', 'Api\GameController@getGameCCU');
     Route::post('search_itemstat', 'Api\GameController@searchItemStat');
     Route::post('check_usr_from_email', 'Api\GameController@checkUsrFromEmail');
     Route::post('player_search', 'Api\GameController@playerSearch');
     Route::post('guild_search', 'Api\GameController@guildSearch');
     Route::post('item_search', 'Api\GameController@itemSearch');
     Route::post('get_itemlogreport', 'Api\GameController@itemlogreport');
     Route::post('get_gmcommandreport', 'Api\GameController@gmcommandreport');
     Route::post('get_moneylogreport', 'Api\GameController@moneylogreport');
     Route::post('buy_withcp', 'Api\GameController@purchaseWithCP');
     Route::post('check_userreg', 'Api\GameController@checkUserRegDate');
});
