<?php

namespace App\Helpers;

use App\Events\SendNotificationEvent;
use App\Models\User;
use App\Notification;

class NotificationHelper
{
//    public static function sendNotification($title, $body, $image, $role, $link = null, $user_id = null)
//    {
//        if ($role == 'sale_rep') {
//            $users = User::where('role_id', 8)->pluck('id')->toArray();
//        } elseif ($role == 'designer') {
//            $users = User::where('role_id', 14)->pluck('id')->toArray();
//        } elseif ($role == 'single') {
//            $users = User::where('id', $user_id)->pluck('id')->toArray();
//        } elseif ($role == 'all') {
//            $users = User::pluck('id')->toArray();
//        } else {
//            $users = [];
//        }
//        $notification = self::createNotification($title, $body, $image, $link, $users);
//        event(new SendNotificationEvent($notification));
//    }

//    protected function createNotification($title, $body, $image, $link, $users)
//    {
//        return Notification::create(['title' => $title, 'body' => $body, 'image' => $image, 'link' => $link, 'unread_users' => json_encode($users)]);
//    }
}
