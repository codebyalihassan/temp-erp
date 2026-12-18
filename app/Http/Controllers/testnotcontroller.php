<?php

namespace App\Http\Controllers;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\Target;
use Illuminate\Http\Request;
use App\Services\FirebaseService;
class testnotcontroller extends Controller
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)
            ->withServiceAccount(storage_path('app/credentials/firebase.json'));
        $this->messaging = $factory->createMessaging();
    }

    public function sendNotification(Request $request)
    {
//        dd('asd');
//        $request->validate([
//            'token' => 'required|string',
//            'title' => 'required|string',
//            'body' => 'required|string',
//            'message' => 'required|string',
//        ]);

        // Prepare your notification
        $notification = [
            'title' => 'asad',
            'body' => 'asad',
        ];

        // Prepare your data
        $data = [
            'message' => 'asad',
        ];


        // Send notification
        $deviceToken = $_REQUEST['token'];
        $notification = Notification::create('asafd', 'asadf');

        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification($notification)
            ->withData($data);

        $this->messaging->send($message);
    }
}
