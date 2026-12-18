<?php

namespace App\Console\Commands;

use App\ApiToken;
use Illuminate\Console\Command;
use Carbon\Carbon;

class CleanExpiredApiTokens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:clean-expired-api-tokens';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete expired API tokens from database';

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
        // Delete expired tokens
        $deleted = ApiToken::where('expires_at', '<', now())->delete();
        
        $this->info("Deleted {$deleted} expired API tokens.");
        
        return 0;
    }
}
