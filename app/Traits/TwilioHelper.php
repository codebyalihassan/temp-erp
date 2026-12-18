<?php

namespace App\Traits;

use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait TwilioHelper
{
    protected function getTwilioContacts($user_id, $portal_number): array
    {
        $conversation = DB::table('twilio_conversations')
            ->select('twilio_conversations.last_message', 'twilio_conversations.last_direction', 'twilio_conversations.count', 'twilio_conversations.last_time', 'twilio_contacts.name', 'twilio_contacts.number', 'twilio_contacts.id', 'twilio_contacts.photo')
            ->join('twilio_contacts', 'twilio_conversations.contact_id', '=', 'twilio_contacts.id')
            ->where('portal_number', $portal_number)
            ->where('twilio_contacts.user_id',$user_id)
            ->orderBy('last_time', 'desc')->get()->toArray();
        $contact_ids_for_twilio = array_column($conversation, 'id');
        $contacts = DB::table('twilio_contacts')->select('id', 'name', 'number', 'photo')->whereNotNull('name')->whereNotIn('id', $contact_ids_for_twilio)->where('user_id', $user_id)->get()->toArray();
        $all_contacts = ['conversation' => $conversation, 'contact' => $contacts];

        $wp_conversation = DB::table('twilio_whatsapp_conversations')
            ->select('twilio_whatsapp_conversations.last_message', 'twilio_whatsapp_conversations.last_direction', 'twilio_whatsapp_conversations.count', 'twilio_whatsapp_conversations.last_time', 'twilio_contacts.name', 'twilio_contacts.number', 'twilio_contacts.id', 'twilio_contacts.photo')
            ->join('twilio_contacts', 'twilio_whatsapp_conversations.contact_id', '=', 'twilio_contacts.id')
            ->where('portal_number', $portal_number)->orderBy('last_time', 'desc')->get()->toArray();
        $contact_ids_for_whatsapp = array_column($wp_conversation, 'id');
        $wp_contacts = DB::table('twilio_contacts')->select('id', 'name', 'number', 'photo')->whereNotNull('name')->whereNotIn('id', $contact_ids_for_whatsapp)->where('user_id', $user_id)->get()->toArray();
        $all_wp_contacts = ['conversation' => $wp_conversation, 'contact' => $wp_contacts];
        return ['twilio' => $all_contacts, 'whatsapp' => $all_wp_contacts];
    }

    protected function getAllCalls($user_id): \Illuminate\Support\Collection
    {
        $all_calls = [];
        //All Calls

        $current_date = date('Y-m-d', strtotime('first day of last month'));
//        $results = DB::table('twilio_call2023')
//            ->select('name',
//                DB::raw("JSON_EXTRACT(data, '$[*].direction') as direction"),
//                DB::raw("JSON_EXTRACT(data, '$[*].time') as time"),
//                DB::raw("JSON_EXTRACT(data, '$[*].status') as status"),
//                DB::raw("JSON_EXTRACT(data, '$[*].recording') as recording"),
//            )
//            ->join('twilio_contacts', 'twilio_call2023.contact_id', '=', 'twilio_contacts.id')
//            ->where('date', '<', $current_date)
//            ->where('twilio_call2023.user_id', $user_id)->get();
        return DB::table('twilio_call_logs')
            ->select('name', 'direction', 'time', 'status', 'recording', 'photo', 'twilio_conversations.customer_number as number')
            ->join('twilio_conversations', 'twilio_call_logs.conversation_id', '=', 'twilio_conversations.id')
            ->join('twilio_contacts', 'twilio_call_logs.contact_id', '=', 'twilio_contacts.id')
            ->where('twilio_call_logs.user_id', $user_id)
            ->where('date', '>=', $current_date)
            ->orderBy('twilio_call_logs.id', 'desc')
            ->take(100)
            ->get();
//        foreach ($results as $result) {
//            $directions = json_decode($result->direction);
//            $times = json_decode($result->time);
//            $statuses = json_decode($result->status);
//            $recordings = json_decode($result->recording);
//            foreach ($directions as $key => $direction) {
//                $all_calls[] = [
//                    'name' => $result->name,
//                    'direction' => $direction,
//                    'time' => $times[$key],
//                    'status' => $statuses[$key],
//                    'recording' => $recordings[$key],
//                ];
//            }
//        }
//        foreach ($results1 as $result1) {
//            $all_calls[] = [
//                'name' => $result1->name,
//                'direction' => $result1->direction,
//                'time' => $result1->time,
//                'status' => $result1->status,
//                'recording' => $result1->recording,
//            ];
//        }
//        $columns = array_column($all_calls, 'time');
//        array_multisort($columns, SORT_DESC, $all_calls);
//        return $all_calls;
    }
    protected function getMessagesAgainstConversation($conversation_id, $requiredCount = 100): array
    {
        $current_date = date('Y-m-d', strtotime('first day of last month'));
        $logs = DB::table('twilio_messages_logs')
            ->select('body', 'direction', 'dateSent', 'type', 'media', 'media_type')
            ->where('conversation_id', $conversation_id)
            ->where('date', '>=', $current_date)
            ->orderBy('dateSent', 'DESC')
            ->take($requiredCount)
            ->get()->toArray();
        $logsCount = count($logs);
        if ($logsCount >= $requiredCount) {
            return $logs;
        }
        $year = date('Y');
        while ($year) {
            $table_name = 'twilio_chat' . $year;
            $previous_table_name = 'twilio_chat' . ($year-1);

            if (Schema::hasTable($table_name) || Schema::hasTable($previous_table_name)) {
                if (Schema::hasTable($table_name)){
                    $chats = DB::table($table_name);
                }else{
                    $chats = DB::table($previous_table_name);
                    $year--;
                }

                $chats = $chats->where('conversation_id', $conversation_id)->where('date', '<', $current_date)->orderBy('date')->pluck('data')->toArray();
                foreach ($chats as $chat) {
                    $chatLogs = json_decode($chat);
                    $logs = array_merge($logs, $chatLogs);
                }
                if (count($logs) >= $requiredCount) {
                    break;
                } else {
                    $year--;
                }
            } else {
                break;
            }

        }
        return $logs;
    }


    protected function getCallsAgainstConversation($conversation_id, $requiredCount = 100): array
    {
        $current_date = date('Y-m-d', strtotime('first day of last month'));
        $logs = DB::table('twilio_call_logs')
            ->select('id', 'direction', 'status', 'time')
            ->where('conversation_id', $conversation_id)
            ->where('date', '>=', $current_date)
            ->get()->toArray();
//        $logsCount = count($logs);
//        if ($logsCount >= $requiredCount) {
//            return $logs;
//        }
        $year = date('Y');
        while ($year) {
            $table_name = 'twilio_call' . $year;
            $previous_table_name = 'twilio_call' . ($year-1);
            if (Schema::hasTable($table_name) || Schema::hasTable($previous_table_name)) {
                if (Schema::hasTable($table_name)){
                    $calls = DB::table($table_name);
                }else{
                    $calls = DB::table($previous_table_name);
                    $year--;
                }

                $calls = $calls->where('conversation_id', $conversation_id)->where('date', '<', $current_date)->orderBy('date')->pluck('data')->toArray();
                foreach ($calls as $call) {
                    $callLogs = json_decode($call);
                    $filteredData = array_map(function ($entry) {
                        return (object)[
                            "direction" => $entry->direction,
                            "status" => $entry->status,
                            "time" => $entry->time,
                        ];
                    }, $callLogs);
                    $logs = array_merge($logs, $filteredData);
                }
                if (count($logs) >= $requiredCount) {
                    break;
                } else {
                    $year--;
                }
            } else {
                break;
            }
        }
        return $logs;
    }

    protected function dateFormatOnChatsTable($chats, $all_messages)
    {
        foreach ($chats as $key => $chat) {
            $carbonDate = strtotime($key);
            $formattedDate = date("j F, Y", $carbonDate);
            $messages = json_decode($chat);
            $all_messages[$formattedDate] = $messages;
        }
        return $all_messages;
    }

    protected function dateFormatOnLogsTable($chats, $all_messages): array
    {
        foreach ($chats as $chat) {
            $date = date('Y-m-d', $chat->dateSent);
            $time = strtotime($date);
            $formattedDate = $this->formatDate($time);
            $all_messages[$formattedDate][] = $chat;
        }
        return $all_messages;
    }

    //IMPORTANT FUNCTION (DON'T REMOVE IT)

//    protected function getCallsAgainstConversation1($portal_number = null, $customer_number = null, $rec = null): array
//    {
//        $current_date = date('Y-m-d', strtotime('first day of last month'));
//        $call_logs = [];
//
//        $conversations = DB::table('twilio_conversations')->select('id');
//        if ($portal_number) {
//            $conversations = $conversations->where('portal_number', $portal_number);
//        }
//        if ($customer_number) {
//            $conversations = $conversations->where('customer_number', $customer_number);
//        }
//        $conversations = $conversations->pluck('id')->toArray();
//        $call_table_name = 'twilio_call' . date('Y');
//        $call_table = DB::table($call_table_name);
//        foreach ($conversations as $conversation_id) {
//            $calls = clone $call_table;
//            $calls = $calls->where('conversation_id', $conversation_id)->where('date', '<', $current_date)->pluck('data', 'date')->toArray();
//            foreach ($calls as $key => $call) {
//                $carbonDate = strtotime($key);
//                $formattedDate = date("j F, Y", $carbonDate);
//                $cls = json_decode($call);
//                if ($rec) {
//                    $filteredArray = array_filter($cls, function ($item) {
//                        return $item->recording !== null && in_array($item->status, ['completed', 'accepted']);
//                    });
//                } else {
//                    $filteredArray = $cls;
//                }
//                $filteredData = array_map(function ($item) {
//                    return (object)[
//                        'id' => @$item->id,
//                        'direction' => @$item->direction,
//                        'time' => @$item->time,
//                        'description' => @$item->description,
//                        'status' => @$item->status,
//                        'duration' => @$item->duration,
//                        'recording' => @$item->recording,
//                        'customer' => @$item->customer,
//                        'user' => @$item->user,
//                    ];
//                }, $filteredArray);
//                $call_logs[$formattedDate] = $filteredData;
//            }
//
//            $calls1 = DB::table('twilio_call_logs')
//                ->join('twilio_contacts', function ($q) {
//                    $q->on('twilio_call_logs.user_id', '=', 'twilio_contacts.user_id');
//                    $q->on('twilio_call_logs.customer_number', '=', 'twilio_contacts.number');
//                })
//                ->join('users', 'users.id', '=', 'twilio_call_logs.user_id')
//                ->select('twilio_call_logs.id', 'twilio_call_logs.date', 'twilio_call_logs.direction', 'twilio_call_logs.time', 'twilio_call_logs.description', 'twilio_call_logs.status', 'twilio_call_logs.duration', 'twilio_call_logs.recording', 'twilio_contacts.name as customer', 'users.name as user_name')
//                ->where('twilio_call_logs.conversation_id', $conversation_id);
//            if ($rec) {
//                $calls1 = $calls1->whereNotNull('recording');
//            }
//            $calls1 = $calls1->where('date', '>=', $current_date)->orderBy('time')->get();
//            foreach ($calls1 as $call1) {
//                $date = date('Y-m-d', $call1->time);
//                $time = strtotime($date);
//                $formattedDate = $this->formatDate($time);
//                $call_logs[$formattedDate][] = (object)['id' => $call1->id, 'direction' => $call1->direction, 'time' => $call1->time, 'description' => $call1->description, 'status' => $call1->status, 'duration' => $call1->duration, 'recording' => $call1->recording, 'customer' => $call1->customer, 'user' => $call1->user_name];
//            }
//        }
//        return $call_logs;
//    }

    protected function getWhatsappAgainstConversation($conversation_id): array
    {
        $all_messages = [];
        $current_date = date('Y-m-d');
        $table_name = 'twilio_whatsapp' . date('Y');
        $chats = DB::table($table_name)->select('data', 'date')->where('conversation_id', $conversation_id)->where('date', '!=', $current_date)->pluck('data', 'date')->toArray();
        foreach ($chats as $key => $chat) {
            $carbonDate = strtotime($key);
            $formattedDate = $this->formatDate($carbonDate);
            $messages = json_decode($chat);
            $all_messages[$formattedDate] = $messages;
        }
        $chats1 = DB::table('twilio_whatsapp_messages_logs')->select('body', 'direction', 'dateSent', 'type', 'file')->where('conversation_id', $conversation_id)->where('date', $current_date)->orderBy('dateSent')->get();
        foreach ($chats1 as $chat1) {
            $all_messages['Today'][] = (object)['body' => $chat1->body, 'direction' => $chat1->direction, 'dateSent' => $chat1->dateSent, 'type' => $chat1->type, 'file' => $chat1->file];
        }
        return $all_messages;
    }

    protected function getAllDatesBetween($start_date, $end_date): array
    {
        $dates = [];
        $current_date = strtotime($start_date);
        $end_date = strtotime($end_date);

        while ($current_date <= $end_date) {
            $dates[] = date('Y-m-d', $current_date);
            $current_date = strtotime('+1 day', $current_date);
        }

        return $dates;
    }

    protected function saveAndUpdateContact($contact, $id = null): array
    {
        $number = preg_replace('/[^0-9]/', '', $contact['number']);
        if ($contact['name'] == $contact['number']) {
            $contact['name'] = $number;
        }
        $contact['number'] = $number;

        $twimil_app = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $contact['user_id'])->first();
        if ($contact['number'] == $twimil_app->number) {
            return ['status' => 'error', 'message' => 'You cannot save your own number as contact'];
        }
        if (!$id) {
            $cont = TwilioContact::where('number', $contact['number'])->where('user_id', $contact['user_id'])->first();
            if ($cont) {
                return ['status' => 'error', 'message' => 'Contact already exists'];
            } else {
                $cont = TwilioContact::create($contact);
                return ['status' => 'success', 'contact' => $cont];
            }
        } else {
            $cont = TwilioContact::where('number', $contact['number'])->where('user_id', $contact['user_id'])->where('id', '!==', $id)->first();
            if ($cont) {
                return ['status' => 'error', 'message' => 'Contact already exists'];
            } else {
                $cont = TwilioContact::where('user_id', $contact['user_id'])->where('id', $id)->first();
                if (!$cont) {
                    return ['status' => 'error', 'contact' => 'Contact not found'];
                }
                if ($cont->number !== $contact['number']) {
                    TwilioConversation::where('contact_id', $cont->id)->where('portal_number', $twimil_app->number)->where('customer_number', $cont->number)->update(['customer_number' => $contact['number']]);
                }
                $cont = TwilioContact::where('id', $id)->update($contact);
                return ['status' => 'success', 'contact' => $cont];
            }
        }
    }

    protected function saveMessage($user_id, $portal_number, $customer_number, $sid, $body, $direction, $date, $dateSent, $type = null, $media = null, $media_type = null): array
    {
        $contact = TwilioContact::where('number', $customer_number)->where('user_id', $user_id)->first();
        if (!$contact) {
            $contact = TwilioContact::create(['name' => $customer_number, 'number' => $customer_number, 'user_id' => $user_id]);
        }
        $conversation = TwilioConversation::where('contact_id', $contact->id)->where('portal_number', $portal_number)->where('customer_number', $customer_number)->first();
        $response_time = $count = 0;
        if (!$conversation) {
            if ($direction == 'inbound') {
                $count = 1;
            }
            $conversation = TwilioConversation::create(['contact_id' => $contact->id, 'portal_number' => $portal_number, 'customer_number' => $customer_number, 'last_time' => $dateSent, 'last_message' => $body, 'last_direction' => $direction, 'count' => $count]);
        } else {
            if ($direction == 'inbound') {
                $count = (int)$conversation->count + 1;
            } else {
                if ($conversation->last_direction == 'inbound') {
                    $time1 = (int)$conversation->last_time;
                    $time2 = time();
                    $response_time = $time2 - $time1;
                }
            }
            $conversation->last_time = $dateSent;
            $conversation->last_message = $body;
            $conversation->last_direction = $direction;
            $conversation->count = $count;
            $conversation->save();
        }
        $create = ['sid' => $sid, 'conversation_id' => $conversation->id, 'date' => $date, 'direction' => $direction, 'body' => $body, 'dateSent' => $dateSent, 'response_time' => $response_time, 'media' => $media, 'type' => $type, 'media_type' => $media_type];
        $message_log = TwilioMessagesLog::create($create);
        $dateSent = date('h:i a');
        return ['sid' => $message_log->sid, 'from' => $message_log->from, 'to' => $message_log->to, 'body' => $message_log->body, 'direction' => $message_log->direction, 'dateSent' => $dateSent, 'customer_name' => $contact->name, 'message_id' => $message_log->id];
    }

    protected function modifyConversationForApp($chats): array
    {
        $newArr = [];
        foreach ($chats as $chat) {
            $newArr = array_merge($newArr, $chat);
        }
        return $newArr;
    }

    protected function backupMessages($month, $year): bool
    {
        $logs = DB::table('twilio_messages_logs')
            ->select('id', 'conversation_id', 'date', 'body', 'direction', 'dateSent', 'response_time', 'media', 'type', 'media_type')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('dateSent')
            ->get();


        $table_name = 'twilio_chat' . $year;
        return $this->generateBackupRecords($logs, $table_name);
    }

    protected function backupCalls($month, $year): bool
    {
        $logs = DB::table('twilio_call_logs')
            ->select(
                'twilio_call_logs.id',
                'twilio_call_logs.date',
                'twilio_call_logs.conversation_id',
                'twilio_call_logs.direction',
                'twilio_call_logs.duration',
                'twilio_call_logs.status',
                'twilio_call_logs.time',
                'twilio_call_logs.description',
                'twilio_call_logs.is_forward',
                'twilio_call_logs.recording',
                'twilio_contacts.name as customer',
                'users.name as user'
            )
            ->join('twilio_contacts', function ($q) {
                $q->on('twilio_call_logs.user_id', '=', 'twilio_contacts.user_id');
                $q->on('twilio_call_logs.customer_number', '=', 'twilio_contacts.number');
            })
            ->join('users', 'users.id', '=', 'twilio_call_logs.user_id')
            ->whereMonth('twilio_call_logs.date', $month)
            ->whereYear('twilio_call_logs.date', $year)
            ->whereNotNull('twilio_call_logs.conversation_id')
            ->where('twilio_call_logs.conversation_id', '!=', 0)
            ->where('twilio_call_logs.role', 'complete')
            ->orderBy('twilio_call_logs.created_at')->get();

        $table_name = 'twilio_call' . $year;
        return $this->generateBackupRecords($logs, $table_name);
    }

    protected function backupWhatsapp($month, $year): bool
    {
        $logs = DB::table('twilio_whatsapp_messages_logs')
            ->select('id', 'conversation_id', 'date', 'body', 'direction', 'dateSent', 'status', 'response_time', 'type', 'media_type', 'file')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('dateSent')
            ->get();

        $table_name = 'twilio_whatsapp' . $year;
        return $this->generateBackupRecords($logs, $table_name);
    }

    protected function formatDate($time)
    {
        $currentDate = time();
        $diff = (int)floor(($currentDate - $time) / (60 * 60 * 24));
        if ($diff === 0) {
            $formattedDate = "Today";
        } elseif ($diff === 1) {
            $formattedDate = "Yesterday";
        } elseif (in_array($diff, [2, 3, 4, 5, 6])) {
            $formattedDate = date("l", $time);
        } else {
            $formattedDate = date("j F, Y", $time);
        }
        return $formattedDate;
    }

    protected function generateBackupRecords($logs, $table_name): bool
    {
//        dd($table_name);
        $groupedLogs = $logs->groupBy('date')->map(function ($logsByDate) {
            return $logsByDate->groupBy('conversation_id')->map(function ($logsByConversationId) {
                return $logsByConversationId->toArray();
            });
        });

        $insert = [];
        $groupedLogs->each(function ($logsByDate, $date) use (&$insert) {
            $logsByDate->each(function ($logsByConversationId, $conversation_id) use (&$insert, $date) {
                foreach ($logsByConversationId as $object) {
                    unset($object->conversation_id);
                    unset($object->date);
                }
                $insert[] = ['date' => $date, 'conversation_id' => $conversation_id, 'data' => json_encode($logsByConversationId)];
            });
        });
        if ($insert) {
            DB::table($table_name)->insert($insert);
            return true;
        }
        return false;
    }

    protected function createNewYear($year, $key)
    {
        if ($key === 'chat') {
            $log_table_name = 'twilio_messages_logs';
            $table_name = 'twilio_chat' . $year;
            if (!Schema::hasTable($table_name)) {
                Schema::connection('mysql')->create($table_name, function ($table) {
                    $table->id();
                    $table->integer('conversation_id')->index();
                    $table->date('date')->index();
                    $table->longText('data');
                    $table->timestamps();
                });
            }
        } elseif ($key === 'call') {
            $log_table_name = 'twilio_call_logs';
            $table_name = 'twilio_call' . $year;
            if (!Schema::hasTable($table_name)) {
                Schema::connection('mysql')->create($table_name, function ($table) {
                    $table->id();
                    $table->string('portal_number')->nullable();
                    $table->string('customer_number')->nullable();
                    $table->date('date')->index();
                    $table->longText('data');
                    $table->integer('user_id')->nullable();
                    $table->integer('contact_id')->nullable();
                    $table->integer('conversation_id')->index();
                    $table->timestamps();
                });
            }
        } elseif ($key === 'whatsapp') {
            $log_table_name = 'twilio_whatsapp_messages_logs';
            $table_name = 'twilio_whatsapp' . $year;
            if (!Schema::hasTable($table_name)) {
                Schema::connection('mysql')->create($table_name, function ($table) {
                    $table->id();
                    $table->integer('conversation_id')->index();
                    $table->date('date')->index();
                    $table->longText('data');
                    $table->timestamps();
                });
            }
        } else {
            $log_table_name = null;
        }
//        dd($log_table_name);
        if ($log_table_name) {
            $log = DB::table($log_table_name)->select('id')->whereYear('date', $year)->orderBy('id')->first();
            if(!$log){
                $log = DB::table($log_table_name)->select('id')->whereYear('date', $year-1)->orderBy('id',"DESC")->first();
            }
            DB::table('twilio_backup_tables')->insert(['key' => $key, 'year' => $year, 'start_id' => $log->id, 'end_id' => 999999999]);
        }
    }

    protected function updateLastIdOfYear($year, $key, $number = null)
    {
        if ($key === 'chat') {
            $log_table_name = 'twilio_messages_logs';
        } elseif ($key === 'call') {
            $log_table_name = 'twilio_call_logs';
        } elseif ($key === 'whatsapp') {
            $log_table_name = 'twilio_whatsapp_messages_logs';
        } else {
            $log_table_name = null;
        }

        if ($log_table_name) {
            $log = DB::table($log_table_name)->select('id')->whereYear('date', $year)->orderBy('id', 'DESC')->first();
            DB::table('twilio_backup_tables')->where('key', $key)->where('year', $year)->update(['end_id' => $log->id]);
        }
    }

    protected function getRecordFromBackup($id, $key)
    {
        $backupTable = DB::table('twilio_backup_tables');

        $table = clone $backupTable;

        $currentYear = date('Y');

        $table = $table->select('start_id')->where('key', $key)->where('year', $currentYear)->first();
        if ($table->start_id <= $id) {
            $table_name = "twilio_$key$currentYear";
        } else {
            $table = clone $backupTable;
            $table = $table->select('year')->where('key', $key)->where('start_id', '<=', $id)->where('end_id', '>=', $id)->first();
            $table_name = "twilio_$key$table->year";
        }

        $calls = DB::table($table_name)->select('data')->where('data', 'like', '%"id":' . $id . ',%')->first();
        $logs = json_decode($calls->data);
        $filteredArray = array_filter($logs, function ($element) use ($id) {
            return $element->id === $id;
        });
        return $filteredArray[0];
    }


    protected function getRecordFromID($key, $id)
    {
        if ($key == 'chat') {
            $logsTable = 'twilio_messages_logs';
        } elseif ($key == 'call') {
            $logsTable = 'twilio_call_logs';
        } elseif ($key == 'whatsapp') {
            $logsTable = 'twilio_whatsapp_messages_logs';
        } else {
            return null;
        }

        $call = DB::table($logsTable)->where('id', $id)->first();
        if (!$call) {
            $backupTable = DB::table('twilio_backup_tables')->select('year')->where('key', 'call')->where('start_id', '<', $id)->where('end_id', '>', $id)->first();
            if ($backupTable) {
                $table_name = 'twilio_chat' . $backupTable->year;
                $log = DB::table($table_name)->select('data')->where('data', 'like', '%"id":' . $id . ',%')->first();
                if ($log) {
                    $logs = json_decode($log->data);
                    return collect($logs)->firstWhere('id', $id);
                }
                return null;
            }
            return null;
        }
        return $call;
    }

    public function getBackup()
    {

        if (function_exists('exec')) {
            echo "exec is enabled";
        } else {
            echo "exec is disabled";
        }
        die();

        $database = env('DB_DATABASE');
        $mysqlUser = env('DB_USERNAME');
        $mysqlPass = env('DB_PASSWORD');

        $backupFileName = 'backup_12_' . $database . '_' . date('Y-m-d_H-i-s') . '.sql';

// Set the backup file path
        $backupFilePath = public_path(). '/' . $backupFileName;

        $command = "mysqldump --host=localhost --user={$mysqlUser} --password={$mysqlPass} {$database} > {$backupFilePath}";

        system($command, $result);
        if ($result === false) {
            dd("very good");
        }
        dd($command,$result,"wao");
        $results = DB::connection()->select("SHOW TABLES");

        $tableNames = [];

        foreach ($results as $result) {
            $result = get_object_vars($result);
            $key = "Tables_in_$database";
            $tableNames[] = $result[$key];
        }

        $query = "SELECT * FROM ";

        foreach ($tableNames as $tableName) {
            $query .= "$tableName UNION ALL ";
//            $query .= "{$tableNames[0]} UNION ALL ";
        }

        $query = rtrim($query, ' UNION ALL ');
        dd($query);

        $results = DB::connection()->select("SELECT * FROM account_settings UNION ALL addpics UNION ALL addsences UNION ALL admission_enquiries UNION ALL assignments UNION ALL books UNION ALL class_settings UNION ALL complains UNION ALL controls UNION ALL csv_data UNION ALL datasheets UNION ALL departments UNION ALL designations UNION ALL driver_locations UNION ALL expenses UNION ALL failed_jobs UNION ALL fee_settings UNION ALL fee_vouchers UNION ALL fees UNION ALL front_desks UNION ALL guardians UNION ALL inventory UNION ALL inventory_category UNION ALL inventory_issue_return UNION ALL leaves UNION ALL libarays UNION ALL live_classes UNION ALL marks UNION ALL migrations UNION ALL monthly_fees UNION ALL notifications UNION ALL password_resets UNION ALL permissions UNION ALL personal_access_tokens UNION ALL phone_call_logs UNION ALL postal_dispaches UNION ALL postal_receives UNION ALL result_details UNION ALL results UNION ALL routes UNION ALL saleries UNION ALL satff_attendances UNION ALL school_attendances UNION ALL school_notifications UNION ALL section_settings UNION ALL software_settings UNION ALL staff UNION ALL staffleaves UNION ALL student_attendances UNION ALL student_boarding_bus UNION ALL student_notifications UNION ALL students UNION ALL subjcet_settings UNION ALL timetables UNION ALL timing_settings UNION ALL transports UNION ALL upload UNION ALL user_invoices UNION ALL user_permissions UNION ALL users UNION ALL visit_books");
        $results = DB::connection()->select($query);
        dd($results);

        $filename = "database_" . date("Y-m-d_H-i-s") . ".sql";

        $headers = [
            'Content-Type' => 'application/octet-stream',
        ];

        $callback = function () use ($results) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

            foreach ($results as $row) {
                fwrite($handle, "INSERT INTO `" . $row->Table . "` VALUES(");

                $columns = array_keys($row);

                foreach ($columns as $column) {
                    fwrite($handle, "'" . str_replace("'", "\\'", $row->$column) . "',");
                }

                fwrite($handle, "\b);\n");
            }

            fwrite($handle, "\nSET FOREIGN_KEY_CHECKS = 1;\n");

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, $headers);
    }

}
