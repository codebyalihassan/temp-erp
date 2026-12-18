<?php

namespace App\Http\Controllers\Emails;

use App\Email;
use App\EmailContact;
use App\EmailUser;
use App\Events\ReceiveEmail;
use App\Http\Controllers\Controller;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Webklex\IMAP\Facades\Client as ClientFacade;
use App\Traits\Email as EmailTrait;

class EmailController extends Controller
{
    use EmailTrait;

    public function index(Request $request)
    {
        $user_id = $request->user_id;
        if (!$user_id) {
            $user_id = Auth::user()->id;
        }
        $email_user = DB::table('email_contacts')
            ->select('email_contacts.id', 'email_users.user_id', 'name', 'email')
            ->join('email_users', function ($q) {
                $q->on('email_users.user_id', '=', 'email_contacts.user_id');
                $q->on('email_users.username', '=', 'email_contacts.email');
            })
            ->where('email_contacts.user_id', $user_id)
            ->first();
        $folders = ['inbox' => ['count' => 0, 'icon' => 'fas fa-envelope'], 'sent' => ['count' => 0, 'icon' => 'fas fa-paper-plane'], 'draft' => ['count' => 0, 'icon' => 'fa fa-file-lines'], 'trash' => ['count' => 0, 'icon' => 'fa fa-trash-can']];
        $contacts = DB::table('email_contacts')->select('id', 'email')->where('user_id', $user_id)->get();
        $email_table = DB::table('emails');
        foreach ($folders as $folder => $count) {
            $email = clone $email_table;
            $count = $email->where('folder', $folder)->where('user_id', $user_id)->count();
            $folders[$folder]['count'] = $count;
        }
        return view('vendor.voyager.emails.browse', compact('folders', 'contacts', 'email_user'));
    }

    public function store(Request $request)
    {

        $fromUser = DB::table('email_users')->select('users.name', 'username as email')
            ->join('users', 'users.id', '=', 'email_users.user_id')
            ->where('email_users.id', $request->from_id)->first();
        $email_contacts = DB::table('email_contacts')->select('name', 'email')->whereIn('id', $request->to_ids)->get()->toArray();
        $attachments = $request->attachments;
        if (!empty($attachments)) {
            $attachments = explode(' ', $request->attachments);
            $newAttachments = [];
            foreach($attachments as $key => $attachment){
                $name = $this->getFileName($attachment);
                $newAttachments[$key] = ['name'=>$name,'url'=>$attachment];
            }
            $attachments = $newAttachments;
        }


        $data = [
            'from' => $fromUser,
            'to' => $email_contacts,
//            'cc'=>$email_contacts,
//            'bcc'=>$email_contacts,
            'subject' => $request->subject,
            'body' => $request->body,
            'attachments' => $attachments,
        ];



        $responseData = $this->sendEmail($data);
        if ($responseData['status']) {
            $create = [
                'subject' => $request->subject,
                'from_ids' => json_encode([$request->from_ids]),
                'to_ids' => json_encode($request->to_ids),
                'cc_ids' => $request->cc_ids ? json_encode($request->cc_ids) : null,
                'bcc_ids' => $request->bcc_ids ? json_encode($request->bcc_ids) : null,
                'html' => $request->body,
                'attachments' => $attachments ? json_encode($attachments) : null,
                'folder' => 'sent',
                'user_id' => $request->user_id,
                'date' => date('Y-m-d H:i:s')
            ];
            $mail = Email::create($create);
            if ($mail) {
                return ['status' => true, 'message' => 'Email sent successfully'];
            }
        }
        return ['status' => false, 'message' => $responseData['message']];

    }

    public function show($id)
    {
        $mail = Email::findOrFail($id);
        $mail->seen = 1;
        $mail->save();
        return view('vendor.voyager.emails.email-detail', compact('mail'))->render();
    }

    public function email_listing(Request $request, $folder, $page)
    {
        $user_id = $request->user_id;
        $mails = Email::where('user_id', $user_id)
            ->where('folder', $folder)
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'page', $page);
        return ['html' => view('vendor.voyager.emails.email-listing', compact('mails', 'folder'))->render(), 'count' => $mails->total()];
    }

    public function emails_to_move(Request $request, $action)
    {
        $records = Email::whereIn('id', $request->ids);
        if ($action === 'delete') {
            if ($request->folder === 'trash') {
//                $records->delete();
                return ['message' => 'You Dont have right to delete permanently'];
            } else {
                $records->update(['folder' => 'trash', 'previous_folder' => $request->folder]);
                return ['message' => 'Successfully move to trash'];
            }
        } else {
            $folders = ['inbox' => 0, 'sent' => 0, 'draft' => 0];
            foreach ($records->get() as $record) {
                $previous = $record->previous_folder;
                $folders[$previous]++;
                $record->update(['folder' => $previous]);
            }
            return ['message' => 'Successfully move to trash', 'folders' => $folders];

        }
    }

    public function append_new_email(Request $request)
    {
        return view('vendor.voyager.emails.listing', ['mail' => (object)$request->all()])->render();
    }

    public function get_details(Request $request, $username)
    {
        $token = $request->header('rToken');
        $user = EmailUser::where('username', $username)->where('token', $token)->first();
        if (!$user) {
            return false;
        }
        $user->token = null;
        $user->save();
        return true;
    }
}
