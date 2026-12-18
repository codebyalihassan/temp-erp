<?php

namespace App\Resolvers;

use Illuminate\Support\Facades\Request;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class LatitudeResolver implements Resolver
{
    public static function resolve(Auditable $auditable)
    {
        $lat = Request::input('latitude');
        if ($lat !== null && $lat !== '') {
            return (string) $lat;
        }

        if (session()->has('login_latitude')) {
            $sessionLat = session('login_latitude');
            if ($sessionLat !== null && $sessionLat !== '') {
                return (string) $sessionLat;
            }
        }

        return null;
    }
}
