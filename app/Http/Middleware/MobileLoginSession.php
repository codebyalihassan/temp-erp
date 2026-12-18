<?php

namespace App\Http\Middleware;

use App\Repositories\UsersRepository;
use App\UserSession;
use Closure;

class MobileLoginSession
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





        if(isset(getallheaders()['session_id']) && getallheaders()['session_id'] != ""){

            $session =  UserSession::where('session_id',getallheaders()['session_id'])->where('device_token',getallheaders()['device_token'])->first();


          if($session)
          {

              return $next($request);
          }
          else
          {
              return redirect('api/session_out');
          }

        }

        else{


          return redirect('api/session_out');
        }


    }
}
