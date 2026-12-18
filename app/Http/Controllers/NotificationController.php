<?php

namespace App\Http\Controllers;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\MessagesLog;
use App\Models\Customer;
use App\Models\User;
use App\Notification;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
use App\TwilioTwimilApp;
use App\TwilioWhatappConversation;
use App\TwilioWhatsappMessagesLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user_id = Auth::user()->id;
        $notifications = DB::table('notifications')
            ->where(function ($query) use ($user_id) {
                $query->whereJsonContains('read_users', $user_id)
                    ->orWhereJsonContains('unread_users', $user_id);
            })
            ->orderBy('id','desc')
            ->get();
        return view('vendor.voyager.notifications.browse',compact('notifications'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function get_notifications(Request $request)
    {
        $user_id = Auth::user()->id;
        $notifications = DB::table('notifications')
            ->where(function ($query) use ($user_id) {
                $query->whereJsonContains('read_users', $user_id)
                    ->orWhereJsonContains('unread_users', $user_id);
            })
            ->orderBy('id','desc')
            ->take(10)
            ->get();
        return ['user_id'=>$user_id,'notifications'=>$notifications];
    }

    public function read_notification ($id)
    {
        $notification = Notification::find($id);
        if($notification){
            $user_id = Auth::user()->id;
            $unread_users = json_decode($notification->unread_users);
            if($unread_users && in_array($user_id,$unread_users)){
                $unread_users = array_values(array_diff($unread_users, [$user_id]));
            }
            if(!$unread_users){
                $unread_users = null;
            }else{
                $unread_users = json_encode($unread_users);
            }

            $read_users = json_decode($notification->read_users);
            if(!$read_users){
                $read_users = [$user_id];
            }else{
                if(!in_array($user_id,$read_users)){
                    $read_users[] = $user_id;
                }
            }
            $read_users = json_encode($read_users);

            $notification->read_users = $read_users;
            $notification->unread_users = $unread_users;
            $notification->save();
            return ['alert'=>'success','message'=>'Notification Read'];
        }
        return ['alert'=>'error','message'=>'Notification Not Found'];
    }

    public function getNotifications(Request $request)
    {
        return view("vendor.voyager.notifications-li")->render();
    }
}
