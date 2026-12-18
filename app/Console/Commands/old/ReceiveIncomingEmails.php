<?php

namespace App\Console\Commands\old;

use App\Traits\Email;
use Illuminate\Console\Command;

class











ReceiveIncomingEmails extends Command
{

    use Email;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'receive:emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch new messages by utilising imap idle';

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
        \Log::info('envery minute');
//        $users = DB::table('email_users')->select('user_id','username')->get();
//        foreach($users as $user){
//            $account = [
//                'host' => 'imap.one.com',
//                'port' => 993,
//                'protocol' => 'imap',
//                'encryption' => 'ssl',
//                'validate_cert' => true,
//                'username' => $user->username,
//                'password' => $this->getPassword($user->username)
//            ];
//            $client = ClientFacade::make($account);
//            $client->connect();
//            $folder = $client->getFolder('INBOX');
//            $messages = $folder->query()->since(date('Y-m-d'))->get();
//            if($messages->count()){
//                foreach($messages as $message){
////                    dd($message);
//                    $this->saveIncomingEmail($message);
//                }
//            }
//        }
    }

    protected function getPassword($username)
    {
        $password = [
            'javed@biztekapps.com' => config('sensitive.app.mail_test_password'),
        ];
        return $password[$username];
    }
}
