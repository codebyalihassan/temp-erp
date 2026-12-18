<?php

namespace App\Http\Controllers\API\Flutter;

use App\Http\Controllers\Controller;
use App\Traits\TwilioHelper;
use App\Traits\TwilioMessages;
use App\TwilioContact;
use App\TwilioMessagesLog;
use App\TwilioTwimilApp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Traits\Whatsapp;
use Illuminate\Support\Facades\Validator;


class TwilioController extends Controller
{
    use Whatsapp, TwilioMessages, TwilioHelper;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function contactsAndLogs(Request $request)
    {
        $user_id = Auth::user()->id;
        $app = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $user_id)->first();
        $portal_number = $app->number;
        $twilio = $this->getTwilioContacts($user_id, $portal_number);
        $chats = $twilio['twilio']['conversation'];
        $contacts = $twilio['twilio']['contact'];
        $logs = $this->getAllCalls($user_id);
        return response()->json(['chats' => $chats, 'contacts' => $contacts, 'logs' => $logs]);
    }

    public function conversation(Request $request,$number)
    {
        $all_messages = [];
        $user_id = Auth::user()->id;
        $twimil = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $user_id)->first();
        $caller_id = $twimil->number;
        $portal_number = str_replace('+', '', $caller_id);
        $contact = DB::table('twilio_contacts')->select('id', 'is_whatsapp')->where('number', $number)->where('user_id', $user_id)->first();
        $conversation_table = DB::table('twilio_conversations');
        $get_query = clone $conversation_table;
        $conversation = $get_query->select('id')->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->first();
        if ($conversation) {
            $conversation_table->where('portal_number', $portal_number)->where('customer_number', $number)->where('contact_id', $contact->id)->update(['count' => 0]);
            $all_messages = $this->getMessagesAgainstConversation($conversation->id);
            $all_messages = $this->modifyConversationForApp($all_messages);
        }
        return response($all_messages);
    }

    public function saveContact(Request $request, $id = null)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'number' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['status'=>'error','message'=>$validator->errors()->first()], 401);
        }
        $user_id = Auth::user()->id;
        $name = $request->first_name.' '.$request->last_name;
        $request->merge(['number' => $request->number]);
        $request->merge(['name' => $name]);
        $request->merge(['user_id' => $user_id]);
        $contact = $request->except('first_name','last_name');
        $response = $this->saveAndUpdateContact($contact,$id);
        return response($response);
    }

    public function saveSms(Request $request){
        $validator = Validator::make($request->all(), [
            'to' => 'required',
            'body' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['status'=>'error','message'=>$validator->errors()->first()], 401);
        }

        $toNumber = preg_replace('/[^0-9]/', '', $request->to);
        $user_id = Auth::user()->id;
        $twimil_app = TwilioTwimilApp::select('number')->where('user_id',$user_id)->first();
        $fromNumber = $twimil_app->number;
        $request->merge(['to' => $toNumber]);
        $request->merge(['from' => $fromNumber]);
        $request->merge(['user_id' => $user_id]);
        $response = $this->sendSMS($request->all());
        return response($response);
    }
    public function callStore(Request $request){
        $validator = Validator::make($request->all(), [
            'number1' => 'required',
            'message' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['status'=>'error','message'=>$validator->errors()->first()], 401);
        }else{
            return 'haaaaaa';
        }
        $user_id = Auth::user()->id;
        $number = preg_replace('/[^0-9]/', '', $request->number);
        $request->merge(['number' => $number]);
        $request->merge(['user_id' => $user_id]);
        $response = $this->sendSMS($request);
        return response($response);
    }

    public function geRecentContacts(Request $request)
    {
        return DB::table('twilio_contacts')->whereIn('id',$request->ids)->get();
    }
}
