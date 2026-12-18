<?php

namespace App\Console\Commands\old;

use App\Traits\TwilioMessages;
use App\Traits\Whatsapp;
use App\TwilioCallLog;
use Illuminate\Console\Command;

class CallStatusUpdate extends Command
{
    use Whatsapp, TwilioMessages;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:call-status-update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command is for update call status in twilio calls';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();

    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $calls = TwilioCallLog::with('user','customer')->whereIn('role',['child','parent'])->limit(2)->get();
        $client = $this->twilio_client();
        foreach($calls as $call){
            if($call->call_id){
                //GET Recording URL
                $twilio = clone $client;
                $recordings = $twilio->recordings->read(["callSid" =>$call->call_id],1);
                $recording = null;
                if(count($recordings) > 0){
                    $recording = $recordings[0]->mediaUrl;
                }
                if($call->role == 'child'){
                    $twilio = clone $client;
                    $twilio_calls = $twilio->calls->read(["parentCallSid" => $call->call_id]);
                    if(count($twilio_calls) > 0){
                        $twilio_call = $twilio_calls[0];
                        $update = ['role'=>'complete','call_id'=>$twilio_call->sid,'status'=>$twilio_call->status,'start_time'=>$twilio_call->startTime->getTimestamp(),'end_time'=>$twilio_call->endTime->getTimestamp(),'duration'=>$twilio_call->duration,'recording'=>$recording];
                        $call->update($update);
                    }
                    else{
                        $call->delete();
                    }
                }else{
                    $twilio = clone $client;
                    $twilio_call = $twilio->calls($call->call_id)->fetch();
                    $status = $twilio_call->status;
                    if($call->status == 'accepted'){
                        $status = 'accepted';
                    }
                    $update = ['role'=>'complete','status'=>$status,'start_time'=>$twilio_call->startTime->getTimestamp(),'end_time'=>$twilio_call->endTime->getTimestamp(),'duration'=>$twilio_call->duration,'recording'=>$recording];
                    $call->update($update);
                }
                if($call->recording && in_array($call->status,['completed','accepted'])){
                    $text = "Sale Represenative: ".@$call->user->name."\nCustomer: ".@$call->customer->name."\nTime: ".date('H:i:s',$call->time)."\nDuration: ".gmdate('H:i:s',$call->duration)."\nhttps://erp.print247.us/recording-logs/$call->user_id?call_id=$call->id";
                    $post = [
                        'groupId' => "120363180337219453",
                        "text" => $text,
                        'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8',
                        'instance' => 'print247'
                    ];
                    $this->sendTextGroup($post);
                }
            }else{
                $call->delete();
            }
        }
    }
}
