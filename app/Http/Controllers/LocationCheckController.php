<?php

namespace App\Http\Controllers;

class LocationCheckController extends Controller
{
    /**
     * Public device location diagnostic page (not under /admin).
     */
    public function index()
    {
        return view('check-location');
    }
}
