<?php

namespace App\Traits;

use App\Events\SendNotificationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait Notification
{
//    public function sendNotification($title, $body, $image, $role, $link = null, $user_id = null)
//    {
//        if ($role == 'admin') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'admin');
//            })->pluck('id')->toArray();
//        } elseif ($role == 'manager') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'manager');
//            })->pluck('id')->toArray();
//        } elseif ($role == 'sale_rep') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'sales');
//            })->pluck('id')->toArray();
//        } elseif ($role == 'designer') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'designer');
//            })->pluck('id')->toArray();
//        } elseif ($role == 'dieline') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'designer');
//            })->whereHas('roles', function ($q) {
//                    $q->where('name', 'dieline');
//                })->pluck('id')->toArray();
//        } elseif ($role == 'accountant') {
//            $users = User::whereHas('role', function ($q) {
//                $q->where('name', 'accountant');
//            })->pluck('id')->toArray();
//        } elseif ($role == 'single') {
//            $users = User::where('id', $user_id)->pluck('id')->toArray();
//        } elseif ($role == 'all') {
//            $users = User::pluck('id')->toArray();
//        } else {
//            $users = [];
//        }
//        $notification = $this->createNotification($title, $body, $image, $link, $users);
//        event(new SendNotificationEvent($notification));
//    }

    protected function createNotification($title, $body, $image, $link, $users)
    {
        return \App\Notification::create(['title' => $title, 'body' => $body, 'image' => $image, 'link' => $link, 'unread_users' => json_encode($users)]);
    }

    protected function getUserNameFromTable($table, $id)
    {
        $user = DB::table($table)->select('name')->where('id', $id)->first();
        return @$user->name ?? 'Unknown Person';
    }

    protected function getTableRecord($table_name, $id)
    {
        return DB::table($table_name)->where('id', $id)->first();
    }


}
