<?php

namespace App\Console\Commands;

use App\Repositories\MobileDashboardRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LogOutAllUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:log-out-all-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Log out all users';

    /**
     * Create a new command instance.
     *
     * @return void
     */

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        DB::table('users')->update(['morning_quote' => 0,'afternoon_quote' => 0]);
    }
}
