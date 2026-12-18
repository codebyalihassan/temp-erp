<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EComController extends Controller
{
    public function getEComUsers()
    {
        return User::whereHas("role", function ($q) { $q->where("name", "sales"); })
            ->whereHas("roles", function ($q) { $q->where("name", "e_com_user"); })
            ->pluck("name", "zoho_client_id")->toArray();
    }
}
