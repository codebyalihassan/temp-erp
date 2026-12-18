<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\MessagesLog;
use App\Models\Customer;
use App\Models\User;
use App\Traits\TwilioHelper;
use App\Traits\TwilioMessages;
use App\Traits\Whatsapp;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioCronJob;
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

class TwilioCronJobController extends Controller
{
    use TwilioHelper;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $backups = DB::table('twilio_cron_jobs')->where('year','!=',0)->where('month','!=',0)->get();
        return view('vendor.voyager.twilio-cron-jobs.browse',compact('backups'));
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

    public function take_backup($id)
    {
        $backup = TwilioCronJob::find($id);
        if($backup->status === 0){
            $month = $backup->month;
            $year = $backup->year;

            $currentMonth = date('n');
            $currentYear = date('Y');

            if($month == $currentMonth && $year == $currentYear){
                return redirect('/admin/twilio-cron-jobs')->with(['message'=>'No Backup For Current Month','alert-type'=>'error']);
            }elseif($currentYear < $year){
                return redirect('/admin/twilio-cron-jobs')->with(['message'=>'No Backup For Upcoming Month','alert-type'=>'error']);
            }elseif($currentYear == $year && $currentMonth < $month){
                return redirect('/admin/twilio-cron-jobs')->with(['message'=>'No Backup For Upcoming Month','alert-type'=>'error']);
            }

            if(in_array($month,[1,12])){
                if($month == 1){
                    $this->createNewYear($year,$backup->key);
                }else{
                    $this->updateLastIdOfYear($year,$backup->key);
                }
            }
            if ($month == 12) {
                $nextMonth = 1;
                $nextYear = $year + 1;
            } else {
                $nextMonth = $month + 1;
                $nextYear = $year;
            }
            $nextBackup = TwilioCronJob::where('month',$nextMonth)->where('year',$nextYear)->where('key',$backup->key)->first();
            if(!$nextBackup){
                TwilioCronJob::create(['month'=>$nextMonth,'year'=>$nextYear,'key'=>$backup->key]);
            }
            if($backup->key == 'chat'){
                $this->backupMessages($month,$year);
            }elseif ($backup->key == 'call'){
                $this->backupCalls($month,$year);
            }elseif ($backup->key == 'whatsapp'){
                $this->backupWhatsapp($month,$year);
            }
            $backup->status = 1;
            $backup->save();
        }
        return redirect('/admin/twilio-cron-jobs')->with(['message'=>'Successfully Backup','alert-type'=>'success']);
    }
}
