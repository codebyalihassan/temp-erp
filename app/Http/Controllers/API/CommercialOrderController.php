<?php

namespace App\Http\Controllers\API;


use App\CommercialOrderProduct;
use App\Http\Controllers\Controller;

class CommercialOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return CommercialOrderProduct::all();
    }

}
