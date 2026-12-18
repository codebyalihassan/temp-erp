<?php

namespace App\Console\Commands\old;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class CheckSiteStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:site-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Site status check aur email notification agar site down ho';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $url = 'http://imp.biztekapps.us/';

        try {
            // Laravel ka HTTP client use karte hue request bhej rahe hain
            $response = Http::timeout(10)->get($url);
        } catch (\Exception $e) {
            // Agar exception aati hai (network issue ya server unreachable)
            $this->sendAlertEmail($url, $e->getMessage());
            $this->error("Site accessible nahi hai. Email bhej di gai hai.");
            return 1;
        }

        if ($response->successful()) {
            $this->info("URL theek tarah se chal raha hai.");
//            $this->sendAlertEmail($url, 'HTTP error code: ' . $response->status());

        } else {
            // Agar response successful nahin hai (HTTP code 200 nahin)
            $this->sendAlertEmail($url, 'HTTP error code: ' . $response->status());
            $this->error("URL se error status mila. Email bhej di gai hai.");
        }

        return 0;
    }

    /**
     * Email notification bhejne ka function
     */
    protected function sendAlertEmail($url, $error)
    {
        // Multiple email addresses as array
        $recipients = [
            'amran6421@gmail.com',
            'biztekapps@gmail.com',
            'hkashifarshad@gmail.com',
            'waqasbahi67@gmail.com'
        ];

        $subject = "Alert: Site Issue Detected";
        $message = "Site: {$url}\nError: {$error}\nUrl down ";

        // Laravel Mail facade ke through raw email send karte hain
        Mail::raw($message, function ($mail) use ($recipients, $subject) {
            $mail->to($recipients)
                ->subject($subject)
                ->from('live@print247.us', 'Site Monitor');
        });
    }

}
