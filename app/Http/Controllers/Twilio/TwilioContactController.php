<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\Traits\TwilioHelper;
use App\TwilioContact;
use App\TwilioWhatappConversation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class TwilioContactController extends Controller
{
    use TwilioHelper;
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        $user = Auth::user();
        $contacts = TwilioContact::with('conversation','wp_conversation');
        if(!$user->hasRole("admin")){
            $contacts = $contacts->where('user_id',$user->id);
        }
        $contacts = $contacts->get();
        return view('vendor.voyager.twilio-contact.browse',compact('contacts'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View
     */

    public function create()
    {
//        dd('okokoko');
        return view('vendor.voyager.twilio-contact.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $contact['user_id'] = Auth::user()->id;
        $contact['number'] = $request->number;
        $contact['name'] = $request->name;
        $response = $this->saveAndUpdateContact($contact);
        if($response['status'] == 'error'){
            return redirect()->back()->with(['message' => $response['message'], 'alert-type' => $response['status']]);
        }else{
            return redirect('admin/twilio-contacts')->with(['message' => ' Added Successfuly', 'alert-type' => 'success']);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Application|Factory|View
     */
    public function show(int $id)
    {
        if(Auth::user()->hasRole('admin')) {
            $messages = [];
            $table_name = 'twilio_chat' . date('Y');
            $chats = DB::table($table_name)
                ->select( $table_name . '.*','twilio_conversations.portal_number','twilio_conversations.customer_number')
                ->join('twilio_conversations', $table_name . '.conversation_id', '=', 'twilio_conversations.id')
                ->where('date', '!=', date('Y-m-d'))->get();
            foreach($chats as $chat) {
                $a1 = json_decode($chat->data);
                foreach($a1 as $a) {
                    if($a->direction == 'outbound-reply'){
                        continue;
                    }
                    $a = get_object_vars($a);
                    $a['portal_number'] = $chat->portal_number;
                    $a['customer_number'] = $chat->customer_number;
                    $messages[] = $a;
                }
            }
            $logs = DB::table('twilio_messages_logs')
                ->select( 'twilio_messages_logs' . '.*','twilio_conversations.portal_number','twilio_conversations.customer_number')
                ->join('twilio_conversations', 'twilio_messages_logs' . '.conversation_id', '=', 'twilio_conversations.id')
                ->where('date', date('Y-m-d'))->get();
            foreach ($logs as $log) {
                if($log->direction == 'outbound-reply'){
                    continue;
                }
                $a['id'] = $log->id;
                $a['direction'] = $log->direction;
                $a['body'] = $log->body;
                $a['dateSent'] = $log->dateSent;
                $a['portal_number'] = $log->portal_number;
                $a['customer_number'] = $log->customer_number;
                $messages[] = $a;
            }

            $columns = array_column($messages, 'dateSent');
            array_multisort($columns, SORT_DESC, $messages);

//            dd($messages);

            return view('vendor.voyager.twilio-twimil-apps.read',compact('messages'));
        }

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Application|Factory|View
     */
    public function edit($id)
    {
        $user_id = Auth::user()->id;
        $contact = TwilioContact::where('user_id',$user_id)->find($id);
        return view('vendor.voyager.twilio-contact.edit',compact('contact'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param  int  $id
     * @return Application|Redirector|RedirectResponse
     */
    public function update(Request $request, $id)
    {


        $user_id = Auth::user()->id;
        $number = $request->number;
        $number = preg_replace('/[^0-9]/', '', $number);
        $twimil_app = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $user_id)->first();
        if($number == $twimil_app->number){
            return redirect()->back()->with(['message' => 'You cannot save your own number as contact', 'alert-type' => 'error']);
        }
        $contacts = TwilioContact::where('number', $number)->where('user_id', $user_id)->count();
        if($contacts > 1){
            return redirect()->back()->with(['message' => 'Contact already exists', 'alert-type' => 'error']);
        } else {
            $contact = TwilioContact::find($id);
            $contact->name = $request->name;
//            $contact->number = $number;
            $contact->save();
            return redirect('admin/twilio-contacts')->with(['message' => ' Updated Successfuly', 'alert-type' => 'success']);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Application|Redirector|RedirectResponse|void
     */
    public function destroy($id)
    {
        $contact=TwilioContact::find($id);
        if(!$contact->conversation && !$contact->wp_conversation){
            $contact->delete();
            return redirect('admin/twilio-contacts')->with(['message'=>'Successfully Deleted','alert-type'=>'info']);
        }

    }
}
