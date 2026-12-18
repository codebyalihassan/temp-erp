<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\MessagesLog;
use App\Models\Customer;
use App\Models\User;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
use App\TwilioTwimilApp;
use App\TwilioWhatappConversation;
use App\TwilioWhatsappMessagesLog;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Schema;
use function RingCentral\Psr7\str;

class TwimilAppController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        $twimil_apps = TwilioTwimilApp::with('user')->get();
        return view('vendor.voyager.twilio-twimil-apps.browse', compact('twimil_apps'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View
     */

    public function create()
    {
        $users = User::all();
        return view('vendor.voyager.twilio-twimil-apps.create', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Application|Redirector|RedirectResponse
     */
    public function store(Request $request)
    {
        $twimil_app = new TwilioTwimilApp();
        $twimil_app->user_id = $request->user_id;
        $twimil_app->name = $request->name;
        $twimil_app->app_id = $request->app_id;
        $twimil_app->number = $request->number;
        $twimil_app->save();

        return redirect('admin/twilio-twimil-apps')->with(['message' => 'Twimil App Added Successfully', 'alert-type' => 'success']);
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return string
     */
    public function show(Request $request, $id)
    {
        if (Auth::user()->hasRole('admin')) {
            if(in_array($id,["chat","call"])){
                $currentYear = date("Y");
                $year = (int)$request->year;
                if(!empty($request->year) && $year <= $currentYear){
                    $logsForLastTwoMonths = $this->getLogsForLastTwoMonths("twilio_messages_logs",["dateSent","direction","body", "type", "media", "media_type"],$year);
                    $dateBeforeTwoMonths = date("Y-m-d",strtotime("last day of -2 months"));
                    $chats = $this->getDataFromDatabase("twilio_{$id}{$year}",["data"],$dateBeforeTwoMonths,"<");
                    dd($chats);
                    $logs = $this->addParentFieldsToChild($chats,$logs);
                    dd($dayBeforeTwoMonths);
                    dd($logsForLastTwoMonths);
                    dd($logsForLastTwoMonths);
                    dd("hnijgjwe");
                }
            }
            if(!empty($request->year)){
                dd("hnijgjwe");
            }
            $date = date("Y-m-d", strtotime("last day of -2 month"));
            if ($id === "chat") {
                $logs = $this->getLogsFromBackupTables("chat",$date);
                $date = date("Y-m-d", strtotime($date." +1 day"));
                $messages = $this->getDataFromDatabase("twilio_messages_logs",["dateSent","direction","body", "type", "media", "media_type"],$date,">");
                $messages = array_merge($messages,$logs);
                return view('vendor.voyager.twilio-twimil-apps.read', compact('messages'));
            }elseif($id === "call"){
                $logs = $this->getLogsFromBackupTables("call",$date);
                $date = date("Y-m-d", strtotime($date." +1 day"));
                $calls = $this->getDataFromDatabase("twilio_call_logs",["time","direction","start_time", "end_time", "duration", "status","recording"],$date,">");
                $calls = array_merge($calls,$logs);
                $calls = [];
                return view('vendor.voyager.twilio-twimil-apps.read', compact('calls'));
            }
        }
        $permissionDenied = true;
        return view('vendor.voyager.twilio-twimil-apps.read', compact("permissionDenied"));
    }

    protected function getLogsFromBackupTables($key,$date)
    {
        $logs= [];
        $year = (int)explode("-", $date)[0];
        while ($year) {
            $tableName = "twilio_{$key}{$year}";
            if (Schema::hasTable($tableName)) {
                $chats = $this->getDataFromDatabase($tableName,["data"],$date,"<");
                $logs = $this->addParentFieldsToChild($chats,$logs);
                $year--;
            } else {
                break;
            }
        }
        usort($logs, [$this, 'sortByDateDescending']);
        return $logs;
    }

    protected function addParentFieldsToChild($chats,$logs)
    {
        foreach ($chats as $chat) {
            $chatLogs = json_decode($chat->data);
            $chatLogs = collect($chatLogs)->map(function ($log) use ($chat) {
                $log->portal_number = $chat->portal_number;
                $log->customer_number = $chat->customer_number;
                $log->name = $chat->name;
                $log->user_name = $chat->user_name;
                return $log;
            })->toArray();
            $logs = array_merge($logs, $chatLogs);
        }
        return $logs;
    }

    protected function getLogsForLastTwoMonths($tableName,$selectedColumn,$year): array
    {

        return DB::table("{$tableName}")
            ->select(array_merge(["{$tableName}.id", "twilio_conversations.portal_number", "twilio_conversations.customer_number", "date", "twilio_contacts.name", "users.name as user_name"],$selectedColumn))
            ->leftJoin('twilio_conversations', "{$tableName}.conversation_id", '=', 'twilio_conversations.id')
            ->leftJoin('twilio_contacts', 'twilio_contacts.id', '=', 'twilio_conversations.contact_id')
            ->leftJoin('users', 'users.id', '=', 'twilio_contacts.user_id')
            ->whereYear("date", $year)
            ->orderBy($selectedColumn[0], "DESC")->get()->toArray();
    }



    protected function getDataFromDatabase($tableName,$selectedColumn,$date,$operator): array
    {
        if (Schema::hasTable($tableName)) {
            return DB::table("{$tableName}")
                ->select(array_merge(["{$tableName}.id", "twilio_conversations.portal_number", "twilio_conversations.customer_number", "date", "twilio_contacts.name", "users.name as user_name"],$selectedColumn))
                ->leftJoin('twilio_conversations', "{$tableName}.conversation_id", '=', 'twilio_conversations.id')
                ->leftJoin('twilio_contacts', 'twilio_contacts.id', '=', 'twilio_conversations.contact_id')
                ->leftJoin('users', 'users.id', '=', 'twilio_contacts.user_id')
                ->whereDate("date", $operator, $date)
                ->orderBy($selectedColumn[0], "DESC")->get()->toArray();
        }else{
            return [];
        }

    }

    protected function sortByDateDescending($a, $b): int
    {
        if (property_exists($a, 'time')) {
            return (int)$b->time - (int)$a->time;
        } else {
            return (int)$b->dateSent - (int)$a->dateSent;
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Application|Factory|View
     */
    public function edit($id)
    {
        $twimil_app = TwilioTwimilApp::find($id);
        $users = User::all();
        return view('vendor.voyager.twilio-twimil-apps.edit', compact('users', 'twimil_app'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Application|RedirectResponse|Redirector
     */
    public function update(Request $request, $id)
    {
//        dd('dlkhndjhsjf');
        $twimil_app = TwilioTwimilApp::find($id);
//        if($twimil_app->user_id != $request->user_id) {
//            $twimil_app->user_id = $request->user_id;
//            $twimil_app->save();
//            DB::table('twilio_contacts')->where('user_id',$twimil_app->user_id)->update(['user_id'=>$request->user_id]);
//            DB::table('twilio_call_logs')->where('user_id',$twimil_app->user_id)->update(['user_id'=>$request->user_id]);
//            $start_year = 2023;
//            $end_year = date('Y');
//            foreach (range($start_year, $end_year) as $year) {
//                $table_name = 'twilio_call' . $year;
//                DB::table($table_name)->where('user_id',$twimil_app->user_id)->update(['user_id'=>$request->user_id]);
//            }
//        }
        $twimil_app->user_id = $request->user_id;
        $twimil_app->name = $request->name;
        $twimil_app->app_id = $request->app_id;
        $twimil_app->number = $request->number;
        $twimil_app->save();

        return redirect('admin/twilio-twimil-apps')->with(['message' => 'Twimil App Updated Successfully', 'alert-type' => 'success']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Application|Redirector|RedirectResponse
     */
    public function destroy($id)
    {
        TwilioTwimilApp::find($id)->delete();
        return redirect('admin/twilio-twimil-apps')->with(['message' => 'Successfully Deleted', 'alert-type' => 'info']);

    }
}
