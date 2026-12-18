<?php

namespace App\Resolvers;

use Illuminate\Support\Facades\Request;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class LongitudeResolver implements Resolver
{
    public static function resolve(Auditable $auditable)
    {
        $lng = Request::input('longitude');
        if ($lng !== null && $lng !== '') {
            return (string) $lng;
        }

        if (session()->has('login_longitude')) {
            $sessionLng = session('login_longitude');
            if ($sessionLng !== null && $sessionLng !== '') {
                return (string) $sessionLng;
            }
        }

        return null;
    }
}
