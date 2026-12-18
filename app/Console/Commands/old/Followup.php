<?php

namespace App\Console\Commands\old;


use App\EmployeProfile;
use App\ExhibitionDetail;
use App\Log;
use App\Models\HrmAttendance;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use DateTime;
use Illuminate\Console\Command;

class Followup extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:Followup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description HeadOfficeAbsentReport';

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
     * @return mixed
     */
    public function handle()
    {
        $datas=Log::where('type','Exhibition Visitor')->orderBy('id', 'desc')->get()->groupBy('ref_id')->chunk(50);;

        foreach ($datas as $data){
            foreach ($data as $key=>$dt){
//            dd($dt[0]->ref_id);
                $ex=ExhibitionDetail::where('id',$dt[0]->ref_id)->where('status',0)->first();
//            dd($ex);
                if(count($dt)>=2 && $ex!=null){
                    $as=$dt->last();
                    $date1 = new DateTime($as->created_at);
                    $date2 = new DateTime();

                    $diff = $date2->diff($date1);

                    $hours = $diff->h;
                    $hours = $hours + ($diff->days*24);

                    if($hours>20){
//        dd($ex->assign_names);
                        $chat_message = new ChatMessage();
                        $chat_message->boldHeader('Follow up '.$key);
                        $chat_message->bold('Print247.us LLC ');
                        $chat_message->nline();
                        $chat_message->dotline();
                        $chat_message->bold(@$ex->assign_names->name.' is not Follow up this '.@$ex->email." Since ".$hours." Hours");



                        $numb = "923415288798";
//            $numb = "923094410441";

                        $numb1 = (string)$numb;
                        $post = array('number' => $numb1, "text" => $chat_message->pre, 'token' => 'e575949feaea3f032eef6d6fc719e709', 'instance' => 'biotech');
                        $response = $this->sendText($post);
$numb = "923214342327";
//            $numb = "923094410441";

                        $numb1 = (string)$numb;
                        $post = array('number' => $numb1, "text" => $chat_message->pre, 'token' => 'e575949feaea3f032eef6d6fc719e709', 'instance' => 'biotech');
                        $response = $this->sendText($post);
                        if(@$ex->assign_names->phone) {

                            $numb = $ex->assign_names->phone;
//            $numb = "923094410441";

                            $numb1 = (string)$numb;
                            $post = array('number' => $numb1, "text" => $chat_message->pre, 'token' => 'e575949feaea3f032eef6d6fc719e709', 'instance' => 'biotech');
                            $response = $this->sendText($post);
                        }
sleep(1);
                    }
                }
                else{

                }
            }

        }

    }
}
