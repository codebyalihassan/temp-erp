<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\TwilioContact;
use App\TwilioConversation;
use App\TwilioMessagesLog;
use App\TwilioTwimilApp;
use App\TwilioWhatappConversation;
use App\TwilioWhatsappMessagesLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Schema;

class TwilioReportsController extends Controller
{
    protected $twilio_chat_start_year = 2023;

    public function index(Request $request)
    {
        $users = TwilioTwimilApp::get();
        $contacts = $user_detail = $records = null;
        $messages = ['total' => 0, 'inbound' => 0, 'outbound' => 0, 'response_time' => 0];
        $calls = [
            'total' => 0,
            'duration' => 0,
            'inbound' => ['total' => 0, 'duration' => 0, 'missed' => 0, 'rejected' => 0, 'accepted' => 0],
            'outbound' => ['total' => 0, 'duration' => 0, 'no_answer' => 0, 'complete' => 0]
        ];

        if (!empty($request->user_id)) {
            $records = 1;
            $userApp = TwilioTwimilApp::with('user')->where('user_id', $request->user_id)->first();
            $contacts = DB::table('twilio_contacts')->select('id', 'name')->where('user_id', $request->user_id)->get();
            $user_detail = ['user' => $userApp->user->name, 'customer' => 'All'];

            if ($userApp) {
                $portal_number = $userApp->number;
                $conversationsQuery = DB::table('twilio_conversations')
                    ->select('id', 'portal_number', 'customer_number')
                    ->where('portal_number', $portal_number);

                if (!empty($request->contact_id)) {
                    $contact = DB::table('twilio_contacts')
                        ->select('number', 'name')
                        ->find($request->contact_id);

                    if ($contact) {
                        $conversationsQuery->where('customer_number', $contact->number);
                        $user_detail['customer'] = $contact->name;
                    }
                }

                $conversations = $conversationsQuery->get();

                foreach ($conversations as $conversation) {
                    $today = date('Y-m-d');
                    $yesterday = date('Y-m-d', strtotime("-1 days"));
                    $week = date('Y-m-d', strtotime("-7 days"));
                    $month = date('Y-m-01');
                    $last_month_start = date('Y-m-01', strtotime("-1 month"));
                    $last_month_end = date('Y-m-31', strtotime("-1 month"));
                    $dateRanges = [
                        'today' => [$today, $today],
                        'yesterday' => [$yesterday, $yesterday],
                        'week' => [$week, $today],
                        'month' => [$month, $today],
                        'last_month' => [$last_month_start, $last_month_end],
                    ];
                    $dateType = $request->date;
                    if (in_array($dateType, ['today', 'yesterday', 'week', 'month', 'last_month'])) {
                        $logs = $this->getMessageLogs($conversation->id, $dateRanges[$dateType]);
                        $messages = $this->countMessages($logs, $messages);
                    } else {
                        if ($dateType == 'year') {
                            $years = [date('Y')];
                            $chat = $this->getMessages($years, $conversation->id);
                            $logs = $this->getMessageLogs($conversation->id, $dateRanges['today']);
                            $logs = array_merge($chat, $logs);
                            $messages = $this->countMessages($logs, $messages);

                            $call1 = $this->getCalls($years, $conversation->portal_number, $conversation->customer_number);
                            $call2 = $this->getCallLogs($conversation->portal_number, $conversation->customer_number, $dateRanges['today']);
                            $logs = array_merge($call1, $call2);
                            $calls = $this->countCalls($logs, $calls);

                        } elseif ($dateType == 'custom') {
                            [$startDate, $endDate] = explode(' - ', $request->datefilter);
                            $startDate = date('Y-m-d', strtotime($startDate));
                            $endDate = date('Y-m-d', strtotime($endDate));
                            $date3MonthsEarlier = date('Y-m-01', strtotime("-3 month"));
                            if ($startDate >= $date3MonthsEarlier) {
                                $logs = $this->getMessageLogs($conversation->id, [$startDate, $endDate]);
                                $messages = $this->countMessages($logs, $messages);

                                $logs = $this->getCallLogs($conversation->portal_number, $conversation->customer_number, $dateRanges['today']);
                                $calls = $this->countCalls($logs, $calls);

                            } elseif ($endDate < $today) {
                                $tables = [date('Y')];
                                $logs = $this->getMessages($tables, $conversation->id);
                                $messages = $this->countMessages($logs, $messages);

                                $logs = $this->getCalls($tables, $conversation->portal_number, $conversation->customer_number);
                                $calls = $this->countCalls($logs, $calls);

                            } else {
                                $start_year = date('Y', strtotime($startDate));
                                $end_year = date('Y', strtotime($endDate));
                                $range = range($start_year, $end_year);

                                $chat = $this->getMessages($range, $conversation->id);
                                $logs = $this->getMessageLogs($conversation->id, $dateRanges['today']);
                                $logs = array_merge($chat, $logs);
                                $messages = $this->countMessages($logs, $messages);

                                $call1 = $this->getCalls($range, $conversation->portal_number, $conversation->customer_number);
                                $call2 = $this->getCallLogs($conversation->portal_number, $conversation->customer_number, $dateRanges['today']);
                                $logs = array_merge($call1, $call2);
                                $calls = $this->countCalls($logs, $calls);
                            }

                        } else {
                            $end_year = date('Y');
                            $range = range($this->twilio_chat_start_year, $end_year);

                            $chat = $this->getMessages($range, $conversation->id);
                            $logs = $this->getMessageLogs($conversation->id, $dateRanges['today']);
                            $logs = array_merge($chat, $logs);
                            $messages = $this->countMessages($logs, $messages);

                            $call1 = $this->getCalls($range, $conversation->portal_number, $conversation->customer_number);
                            $call2 = $this->getCallLogs($conversation->portal_number, $conversation->customer_number, $dateRanges['today']);
                            $logs = array_merge($call1, $call2);
                            $calls = $this->countCalls($logs, $calls);
                        }
                    }
                }
            }
        }
        return view('twilio.reports.browse', compact('users', 'contacts', 'records', 'messages', 'user_detail', 'calls'));
    }

    private function getMessageLogs($conversation_id, $dateRange = null): array
    {
        $logs = DB::table('twilio_messages_logs')
            ->select('direction', 'response_time')
            ->where('conversation_id', $conversation_id);
        if ($dateRange) {
            $logs = $logs->whereBetween('date', $dateRange);
        }
        return $logs->get()->toArray();
    }

    private function getMessages($years, $conversation_id, $dateRange = null): array
    {
        $new_msg = [];
        foreach ($years as $year) {
            if ($year >= $this->twilio_chat_start_year) {
                $chat = DB::table('twilio_chat' . $year)->where('conversation_id', $conversation_id);
                if ($dateRange) {
                    $chat = $chat->whereBetween('date', $dateRange);
                }
                $chat = $chat->pluck('data')->toArray();
                foreach ($chat as $c) {
                    $c_data = json_decode($c);
                    $new_msg = array_merge($new_msg, $c_data);
                }
            }
        }
        return $new_msg;
    }

    private function getCallLogs($portal_number, $customer_number, $dateRange = null): array
    {
        $logs = DB::table('twilio_call_logs')
            ->select('direction', 'duration', 'status')
            ->where('portal_number', $portal_number)->where('customer_number', $customer_number);
        if ($dateRange) {
            $logs = $logs->whereBetween('date', $dateRange);
        }
        return $logs->get()->toArray();
    }

    private function getCalls($years, $portal_number, $customer_number, $dateRange = null): array
    {
        $new_msg = [];
        foreach ($years as $year) {
            if ($year >= $this->twilio_chat_start_year) {
                $chat = DB::table('twilio_call' . $year)->where('portal_number', $portal_number)->where('customer_number', $customer_number);
                if ($dateRange) {
                    $chat = $chat->whereBetween('date', $dateRange);
                }
                $chat = $chat->pluck('data')->toArray();
                foreach ($chat as $c) {
                    $c_data = json_decode($c);
                    $new_msg = array_merge($new_msg, $c_data);
                }
            }
        }
        return $new_msg;
    }

    private function countMessages($c_msg, $messages)
    {
        foreach ($c_msg as $item) {
            if (in_array($item->direction, ['inbound', 'outbound-api'])) {
                $messages['total']++;
                if ($item->direction === 'inbound') {
                    $messages['inbound']++;
                } else {
                    $messages['outbound']++;
                    $messages['response_time'] += $item->response_time;
                }
            }
        }
        return $messages;
    }

    private function countCalls($c_calls, $calls): array
    {
        foreach ($c_calls as $json) {
            $calls['total']++;
            $calls['duration'] += (int)$json->duration;
            if (!empty($json->status)) {
                if ($json->direction === 'inbound') {
                    $calls['inbound']['total']++;
                    if ($json->status === 'missed') {
                        $calls['inbound']['missed']++;
                    } elseif ($json->status === 'rejected') {
                        $calls['inbound']['rejected']++;
                    } elseif ($json->status === 'accepted') {
                        $calls['inbound']['accepted']++;
                    }
                    $calls['inbound']['duration'] += (int)$json->duration;
                } elseif ($json->direction === 'outbound-dial') {
                    $calls['outbound']['total']++;
                    if ($json->status === 'no-answer') {
                        $calls['outbound']['no_answer']++;
                    } elseif ($json->status === 'complete') {
                        $calls['outbound']['complete']++;
                    }
                    $calls['outbound']['duration'] += (int)$json->duration;
                }

            }
        }
        return $calls;
    }
}
