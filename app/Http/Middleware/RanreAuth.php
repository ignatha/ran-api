<?php

namespace App\Http\Middleware;

use Closure;

class RanreAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if($request->hasHeader('app-id')){
            if($request->hasHeader('time')){
                if($request->hasHeader('signature')){
                    $time = $request->header('time');
                    $appId = $request->header('app-id');
                    if($appId=="51t3ranr3"){
                        $token = hash_hmac('sha256', "6fl7j1OZDukiVKATsjyP".$time, "IHF7deJwSyhSaThIDm8Z");
                        if(hash_equals($token, $request->header('signature'))){
                            return $next($request);
                        }else{
                            return response()->json(['code' => 405, 'stat' => false, 'message' => 'token mismatch'], 503);
                        }
                    }else{
                        return response()->json(['code' => 401, 'stat' => false, 'message' => 'unknown app id'], 503);
                    }
                }else{
                    return response()->json(['code' => 902, 'stat' => false, 'message' => 'request signature cannot be null'], 503);
                }
            }else{
                return response()->json(['code' => 903, 'stat' => false, 'message' => 'request time cannot be null'], 503);
            }
        }else{
            return response()->json(['code' => 901, 'stat' => false, 'message' => 'request app id cannot be null'], 503);
        }
    }
}
