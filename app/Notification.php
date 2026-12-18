<?php

namespace App;


use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class Notification extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($record) {
            try {
                $users = json_decode($record->unread_users);
                if(auth()->user()->id!=54){
                    $users[] = 54;
                }
                if(auth()->user()->id!=43){
                    $users[] = 43;
                }
//                $users[] = 17;
//                $users[] = 43;
                $users = array_values(array_unique($users));
                $record->unread_users = json_encode($users);
            } catch (\Exception $e) {
            }
        });
        static::created(function ($record) {
            try {
                $tokens = getFCMTokensFromUserIds(json_decode($record->unread_users));
//                ddWithUserId(43,json_decode($record->unread_users),$tokens);
                sendFCMNotification($record->title, $record->body, $tokens, ["icon" => $record->image, "notifyUser" => "yes"]);
            } catch (\Exception $e) {
            }
        });
    }

}
