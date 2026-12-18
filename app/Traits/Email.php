<?php


namespace App\Traits;

use App\EmailContact;
use App\EmailUser;
use App\Events\ReceiveEmail;
use GuzzleHttp\Client;
use App\Email as EmailModel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

trait Email
{
    protected $projectBucketName = 'print247-8124b';
    protected $baseUrlNgRok = "https://top-ram-grossly.ngrok-free.app/email/public";
    protected function saveIncomingEmail($message)
    {
        $message_id = $message->message_id[0];
        $subject = $message->subject[0];
        $date = $message->date[0]->format('Y-m-d H:i:s');

        $user_id_arr = [];
        $to = $message->to->toArray();
        $newTo = [];
        foreach ($to as $key => $t) {
            $newTo[$key]['name'] = $t->personal ? $t->personal : "";
            $newTo[$key]['email'] = $t->mail;
            $user_id = $this->geUserEmailId($t->mail);
            if ($user_id) {
                $user_id_arr[] = $user_id;
            }

        }
        foreach ($user_id_arr as $user_id) {
            $mail = EmailModel::where('message_id',$message_id)->where('user_id',$user_id)->first();
            if(!$mail){
                $cc_ids = $bcc_ids = null;
                $to_ids = json_encode($this->getEmailContactId($newTo, $user_id));
                $bodies = $message->bodies;
                $text = @$bodies['text'];
                $html = @$bodies['html'];


                $from = $message->from->toArray();
                $newFrom = [];
                foreach ($from as $key => $f) {
                    $fromName = $f->personal ? $f->personal : $f->mail;
                    $newFrom[$key]['name'] = $f->personal ? $f->personal : "";
                    $newFrom[$key]['email'] = $f->mail;
                }
                $from_ids = json_encode($this->getEmailContactId($newFrom, $user_id));

                $cc = $message->cc;
                if ($cc) {
                    $newCc = [];
                    foreach ($cc->toArray() as $key => $c) {
                        $newCc[$key]['name'] = $c->personal ? $c->personal : "";
                        $newCc[$key]['email'] = $c->mail;
                    }
                    $cc_ids = json_encode($this->getEmailContactId($newCc, $user_id));
                }


                $bcc = $message->bcc;
                if ($bcc) {
                    $newBcc = [];
                    foreach ($bcc->toArray() as $key => $bc) {
                        $newBcc[$key]['name'] = $bc->personal ? $bc->personal : "";
                        $newBcc[$key]['email'] = $bc->mail;
                    }
                    $bcc_ids = json_encode($this->getEmailContactId($newBcc, $user_id));
                }

                $attachments = $message->attachments;
                $attachArr = [];
                foreach ($attachments as $attachment) {
                    $id = $attachment->id;
                    $url = $this->getFileUrl($attachment->name, $attachment->content);
                    $html = str_replace("cid:$id", $url, $html);
                    $attachArr[] = ['name'=>$attachment->name,'url'=>$url];
                }
                $attachments = json_encode($attachArr);
                $email = new EmailModel();
                $email->subject = $subject;
                $email->message_id = $message_id;
                $email->date = $date;
                $email->from_ids = $from_ids;
                $email->to_ids = $to_ids;
                $email->cc_ids = $cc_ids;
                $email->bcc_ids = $bcc_ids;
                $email->text = $text;
                $email->html = $html;
                $email->attachments = $attachments;
                $email->folder = 'inbox';
                $email->user_id = $user_id;
                $email->save();

                $eventData = ['id'=>$email->id,'from_name'=>$fromName,'subject'=>$subject,'date'=>$date,'text'=>(strlen($text) > 70) ? substr($text, 0, 70) . '...' : $text];
                event(new ReceiveEmail($eventData,$user_id));
            }

        }
    }

    protected function getFileUrl($fileName, $content): string
    {
        $localFilePath = $this->saveImageInDirectory($fileName, $content);
        $path = 'email/attachments/' . date('Y') . '/' . date('F') . '/' . date('j') . '/' . time() . '-' . rand() . '-' . $fileName;

        $uuid = Uuid::uuid4()->toString();
        $uploadedfile = fopen($localFilePath, 'r');

        app('firebase.storage')->getBucket()->upload($uploadedfile, [
            'name' => $path,
            'metadata' => [
                'firebaseStorageDownloadTokens' => $uuid
            ]]);

        unlink($localFilePath);
        return $this->firebaseBaseUrl() . urlencode($path) . "?alt=media&token=" . $uuid;
    }

    protected function firebaseBaseUrl()
    {
        return "https://firebasestorage.googleapis.com/v0/b/$this->projectBucketName.appspot.com/o/";
    }

    protected function saveImageInDirectory($fileName, $content): string
    {
        $attachmentsDirectory = public_path('attachments');
        if (!File::exists($attachmentsDirectory)) {
            File::makeDirectory($attachmentsDirectory);
        }
        $filePath = $attachmentsDirectory . '/' . $fileName;
        $fp = fopen($filePath, "wb");
        file_put_contents($filePath, $content);
        fclose($fp);
        return $filePath;
    }

    protected function getEmailContactId($arr, $user_id): array
    {
        $ids = [];
        foreach ($arr as $a) {
            $email = EmailContact::select('id')->where('user_id', $user_id)->where('email', $a['email'])->first();
            if (!$email) {
                $email = EmailContact::create(['name' => $a['name'], 'email' => $a['email'], 'user_id' => $user_id]);
            }
            $ids[] = $email->id;
        }
        return $ids;

    }

    protected function geUserEmailId($email)
    {
        $email = EmailUser::select('user_id')->where('username', $email)->first();
        return $email ? $email->user_id : false;

    }
    protected function sendEmail($data)
    {
        $token = Str::random(100);
        EmailUser::where('username',$data['from']->email)->update(['token'=>$token]);
        try {
            $client = new Client();
            $url = "$this->baseUrlNgRok/api/send";
            $headers = [
                'rToken' => $token,
            ];
            $response = $client->post($url, [
                'headers' => $headers,
                'form_params' => $data,
            ]);
            $body = $response->getBody()->getContents();
            $responseData = json_decode($body);
            if($responseData->status){
                return ['status' => true, 'message' => 'Email sent successfully'];
            }else{
                return ['status' => false, 'message' => $responseData->message];
            }
        }catch (\Exception $e){
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    protected function getFileName($firebaseURL)
    {
        $urlParts = parse_url($firebaseURL);
        $path = $urlParts['path'];
        $filename = pathinfo($path, PATHINFO_BASENAME);
        $decodedUrl = urldecode($filename);
        $filename1 = pathinfo($decodedUrl, PATHINFO_BASENAME);
        return substr($filename1, 22);
    }

}
