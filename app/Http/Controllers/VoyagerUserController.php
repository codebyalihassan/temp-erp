<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TCG\Voyager\Facades\Voyager;
use App\Models\User;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;

class VoyagerUserController extends VoyagerBaseController
{



    // POST BR(E)AD
    public function update(Request $request, $id)
    {

        $user=User::find($id);
        dd($user,'as');
//        $user->phone=$request->phone;
//        $user->save();
        if (Auth::user()->getKey() == $id) {
            $request->merge([
                'role_id'                              => Auth::user()->role_id,
                'user_belongstomany_role_relationship' => Auth::user()->roles->pluck('id')->toArray(),
            ]);
        }
//dd($request->all());
        return parent::update($request, $id);

    }
}
