<?php

namespace App\Console\Commands\old;

use App\CommercialOrderToken;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GetCommercialOrderToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:commercial-order-token';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $data = [
            'client_id' => config('sensitive.biotech.client_id'),
            'client_secret' => config('sensitive.biotech.client_secret'),
            'audience' => 'https://apiconnect.sinalite.com',
            'grant_type' => 'client_credentials'
        ];
        $url = "https://api.sinaliteuppy.com/auth/token";

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json'
            ])->post($url, $data);
            $response = $response->json();
            $commercialOrderToken = CommercialOrderToken::first() ?? new CommercialOrderToken();
//            dd($commercialOrderToken);
            $commercialOrderToken->token = $response['access_token'];
            $commercialOrderToken->save();
            return true;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
}
