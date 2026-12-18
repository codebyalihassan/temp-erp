<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\Conversation;
use App\Models\Customer;
use App\TwilioContact;
use App\MessagesLog;
use App\TwilioNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Schema;

class TwilioNumberController extends Controller
{

    public function index()
    {
//        dd('eeeee');
        $numbers = TwilioNumber::all();
        return view('vendor.voyager.twilio-numbers.browse',compact('numbers'));
    }
}
