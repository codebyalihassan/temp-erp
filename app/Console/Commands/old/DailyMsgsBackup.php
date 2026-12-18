<?php

namespace App\Console\Commands\old;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyMsgsBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'messages:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command is run for daily backup of twilio messages from `twilio_messages_logs` to `twilio_chat`+`current_year_number`';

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
    public function handel()
    {
        $dates = [];
        $end_date = date('Y-m-d');
        $current_year = date('Y');
        $end_cron_job_date = strtotime($end_date);
        $twilio_cron_job = DB::table('twilio_cron_jobs');

        //Chat
        $find = clone $twilio_cron_job;
        $a = $find->where('key','chat')->where('date',$end_date)->first();
        if(!$a){
            $twilio_messages_logs = DB::table('twilio_messages_logs');
            $chat_table = 'twilio_chat'.$current_year;
            if(!Schema::hasTable($chat_table)){
                Schema::connection('mysql')->create($chat_table, function($table) {
                    $table->id();
                    $table->integer('conversation_id');
                    $table->date('date');
                    $table->longText('data');
                    $table->timestamps();
                });
            }
            $chat_cron_table = clone $twilio_cron_job;
            $a = $chat_cron_table->select('date')->where('key','chat')->orderBy('date', 'desc')->first();
            $start_date_chat = date('Y-m-d',strtotime('+1 day', strtotime($a->date)));

            //Chat Dates
            $current_chat_date = strtotime($start_date_chat);
            while ($current_chat_date <= $end_cron_job_date) {
                $b = date('Y-m-d', $current_chat_date);
                $dates[] = ['key' => 'chat', 'date' => $b];
                $current_chat_date = strtotime('+1 day', $current_chat_date);
            }

            //Chat Logs
            $start_year = date('Y',strtotime($start_date_chat));
            foreach (range($start_year, $current_year) as $year) {
                $name = 'twilio_chat'.$year;
                $twilio_chat_table = DB::table($name);
                $message_logs = clone $twilio_messages_logs;
                $logs = $message_logs->whereBetween('date',[$start_date_chat,$end_date])->orderBy('dateSent','asc')->get();
                foreach ($logs as $log) {
                    $message = (object)['id' => $log->id, 'body' => $log->body, 'direction' => $log->direction, 'dateSent' => $log->dateSent, 'response_time' => $log->response_time];
                    $find_chat = clone $twilio_chat_table;
                    $chat = $find_chat->where('date',$log->date)->where('conversation_id', $log->conversation_id)->first();
                    if ($chat) {
                        $data = json_decode($chat->data);
                        $arr = [];
                        foreach ($data as $d) {
                            $arr[] = $d->id;
                        }
                        if(!in_array($log->id,$arr)){
                            $data[] = $message;
                            $update = ['data' => $data, 'updated_at' => date('Y-m-d H:i:s')];
                            $update_chat = clone $twilio_chat_table;
                            $update_chat->where('date', $log->date)->where('conversation_id', $log->conversation_id)->update($update);
                        }
                    } else {
                        $insert = ['date' => $log->date, 'conversation_id' => $log->conversation_id, 'data' => json_encode([$message]), 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')];
                        $insert_chat = clone $twilio_chat_table;
                        $insert_chat->insert($insert);
                    }
                }
            }
        }

        //Call
        $find = clone $twilio_cron_job;
        $a = $find->where('key','call')->where('date',$end_date)->first();
        if(!$a){
            $twilio_call_logs = DB::table('twilio_call_logs');
            $chat_table = 'twilio_call'.$current_year;
            if(!Schema::hasTable($chat_table)){
                Schema::connection('mysql')->create($chat_table, function($table) {
                    $table->id();
                    $table->string('portal_number');
                    $table->string('customer_number');
                    $table->date('date');
                    $table->longText('data');
                    $table->integer('user_id');
                    $table->integer('contact_id');
                    $table->timestamps();
                });
            }
            $call_cron_table = clone $twilio_cron_job;
            $b = $call_cron_table->select('date')->where('key','call')->orderBy('date', 'desc')->first();
            $start_date_call = date('Y-m-d',strtotime('+1 day', strtotime($b->date)));


            //Chat Dates
            $current_call_date = strtotime($start_date_call);
            while ($current_call_date <= $end_cron_job_date) {
                $b = date('Y-m-d', $current_call_date);
                $dates[] = ['key' => 'call', 'date' => $b];
                $current_call_date = strtotime('+1 day', $current_call_date);
            }

            //Chat Logs
            $start_year = date('Y',strtotime($start_date_call));
            foreach (range($start_year, $current_year) as $year) {
                $table_name = 'twilio_call'.$year;
                $twilio_call_table = DB::table($table_name);
                $call_logs = clone $twilio_call_logs;
                $logs = $call_logs->whereBetween('date',[$start_date_call,$end_date])->orderBy('created_at','asc')->get();
                foreach ($logs as $log) {
                    $json = ['id'=>$log->id,'direction'=>$log->direction,'duration'=>$log->duration,'status'=>$log->status,'time'=>$log->time];
                    if($log->status == 'completed'){
                        $json['start_time'] = $log->start_time;
                        $json['end_time'] = $log->end_time;
                    }
                    $message = (object)$json;
                    $find_call = clone $twilio_call_table;
                    $call = $find_call->where('date',$log->date)->where('portal_number', $log->portal_number)->where('customer_number', $log->customer_number)->where('user_id',$log->user_id)->where('contact_id',$log->contact_id)->first();
                    if ($call) {
                        $data = json_decode($call->data);
                        $arr = [];
                        foreach ($data as $d) {
                            $arr[] = $d->id;
                        }
                        if(!in_array($log->id,$arr)){
                            $data[] = $message;
                            $update = ['data' => $data, 'updated_at' => date('Y-m-d H:i:s')];
                            $update_call = clone $twilio_call_table;
                            $update_call->where('date', $log->date)->where('portal_number', $log->portal_number)->where('user_id',$log->user_id)->where('customer_number', $log->customer_number)->where('contact_id',$log->contact_id)->update($update);
                        }
                    } else {
                        $insert = ['date' => $log->date, 'portal_number' => $log->portal_number, 'customer_number' => $log->customer_number, 'user_id' => $log->user_id, 'contact_id' => $log->contact_id, 'data' => json_encode([$message]), 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')];
                        $insert_call = clone $twilio_call_table;
                        $insert_call->insert($insert);
                    }
                }
            }
        }

        //Insert Dates
        if($dates){
            $insert_dates = clone $twilio_cron_job;
            $insert_dates->insert($dates);
        }

    }}
