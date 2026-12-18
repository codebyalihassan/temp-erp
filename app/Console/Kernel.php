<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        // 'App\Console\Commands\NoOfQuries',
        // 'App\Console\Commands\DueInvoice',
        // 'App\Console\Commands\OverDueClients',
        // 'App\Console\Commands\QueryInfo',
        // 'App\Console\Commands\SaleAnalysis',
        // 'App\Console\Commands\BestAgents',
        // 'App\Console\Commands\ActiveAgents',
        // 'App\Console\Commands\OrderForm',
        'App\Console\Commands\DatabaseBackup',
        'App\Console\Commands\DatabaseBackupStausChange',
        'App\Console\Commands\old\CallStatusUpdate',
        'App\Console\Commands\old\MonthlyDeleteMessageLogs',
        'App\Console\Commands\Query',
        'App\Console\Commands\SyncCustomersInOdoo',
        //        'App\Console\Commands\SendNotification',
        'App\Console\Commands\SendOrdersInOdoo',
        '\Webklex\IMAP\Commands\ImapIdleCommand',
        '\App\Console\Commands\old\ReceiveIncomingEmails',
        'App\Console\Commands\old\SendCartonsForTracking',
        'App\Console\Commands\old\GetCommercialOrderToken',
        'App\Console\Commands\XmlExport',
        'App\Console\Commands\SyncInvoicesInZoho',
        'App\Console\Commands\SyncCustomerInZoho',
        'App\Console\Commands\SyncPaymentsInZoho',
        'App\Console\Commands\InActiveExpiredSessions',
        'App\Console\Commands\old\CheckSiteStatus',
        'App\Console\Commands\GenerateCustomerReportCache',
        'App\Console\Commands\LogOutAllUsers',
        'App\Console\Commands\CleanExpiredApiTokens',
        'App\Console\Commands\RevokeExpiredBdEditAccess',
        'App\Console\Commands\BackfillCustomerEcomm',

    ];

    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        self::registerSchedule($schedule);
    }

    /**
     * Laravel 11 runs this from bootstrap/app.php. Kernel::schedule() is not called.
     */
    public static function registerSchedule(Schedule $schedule): void
    {
        // $schedule->command('qr:process-pdf')->everyMinute();
         $schedule->command('command:processing-error-alert')->everyMinute();
        $schedule->command('customers:revoke-expired-bd-edit')->everyMinute();

        // cPanel/shared-hosting queue runner: drain this queue and exit so a
        // permanently running Supervisor process is not required. A fresh
        // process also guarantees newly deployed job code/config is loaded.
        $schedule->command(
            'queue:work database --queue=quote-notifications --stop-when-empty --tries=6 --timeout=90 -v'
        )
            ->everyMinute()
            ->withoutOverlapping(5)
            ->appendOutputTo(storage_path('logs/quote-webhook-worker.log'));

        // Zoho Sign work may download multiple signed PDFs, so it uses a
        // separate queue connection with a longer retry window.
        if (config('zoho_sign.enabled')) {
            $schedule->command(
                'queue:work zoho_sign_database --queue=zoho-sign --stop-when-empty --tries=5 --timeout=240 -v'
            )
                ->everyMinute()
                ->withoutOverlapping(5)
                ->appendOutputTo(storage_path('logs/zoho-sign-worker.log'));

            $schedule->command('zoho-sign:reconcile --limit=50')
                ->everyFifteenMinutes()
                ->withoutOverlapping(20)
                ->appendOutputTo(storage_path('logs/zoho-sign-reconcile.log'));
        }





        $schedule->command('command:query')
            ->everyThirtyMinutes()
            ->withoutOverlapping(25)
            ->runInBackground();
        $schedule->command('command:dashboard')->everyFiveMinutes();
        $schedule->command('command:update-packing-list-status')->everyMinute();
        $schedule->command('command:sync-delivered-order-status')
            ->everyFiveMinutes()
            ->withoutOverlapping(10)
            ->appendOutputTo(storage_path('logs/sync-delivered-order-status.log'));
        // Hourly: queue a batch. The worker below drains it through the hour.
        $schedule->command('command:update-shipment-status')
            ->hourly()
            ->withoutOverlapping(50)
            ->appendOutputTo(storage_path('logs/update-shipment-status.log'));
        $schedule->command(
            'queue:work database --queue=shipment-tracking --stop-when-empty --max-jobs=5 --tries=2 --timeout=60 -v'
        )
            ->everyMinute()
            ->withoutOverlapping(10)
            ->appendOutputTo(storage_path('logs/shipment-tracking-worker.log'));
        // Twice daily: once with audits, once without. Remote folder: {date}/{database}
        $schedule->command('command:change_status')->dailyAt('01:00');
        $schedule->command('command:database_backup --with-audit')
            ->dailyAt('01:05')
            ->withoutOverlapping(120)
            ->appendOutputTo(storage_path('logs/database-backup.log'));
        $schedule->command('command:change_status')->dailyAt('13:00');
        $schedule->command('command:database_backup --without-audit')
            ->dailyAt('13:05')
            ->withoutOverlapping(120)
            ->appendOutputTo(storage_path('logs/database-backup.log'));
        $schedule->command('command:sync-customers')->daily();
        $schedule->command('command:commercial-order-token')->daily();
        $schedule->command('command:sync-zoho-invoices')->everyMinute();
        $schedule->command('command:sync-zoho-payments')->everyThreeMinutes();
        $schedule->command('command:delete-zoho-payments')->everyThreeMinutes();
        $schedule->command('command:sync-zoho-quotes')->everyThreeMinutes();
        $schedule->command('command:send-orders-in-odoo')->everyMinute();
        $schedule->command('command:clean-expired-api-tokens')->hourly();
        // Mark DB-tracked login sessions inactive after max idle (2 hours).
        $schedule->command('command:in-active-expired-sessions')
            ->everyFiveMinutes()
            ->withoutOverlapping(5);
        $schedule->command('command:hold-designer-progress')->dailyAt('08:00')->timezone('America/Chicago');
        $schedule->command('command:final-status-update-order-form')->hourly();
        $schedule->command('command:payment-chase-daily')
            ->weekdays()
            ->dailyAt('09:00')
            ->timezone('America/Chicago');
        $schedule->command('command:payment-chase-channel-daily')
            ->weekdays()
            ->dailyAt('09:10')
            ->timezone('America/Chicago');
        foreach (['09:00', '12:00', '15:00'] as $unverifiedAlertAt) {
            $schedule->command('command:unverified-payment-cliq-alert')
                ->weekdays()
                ->dailyAt($unverifiedAlertAt)
                ->timezone('America/Chicago')
                ->withoutOverlapping();
        }

        $schedule->command('command:payment-chase-weekly')->weeklyOn(1, '09:15')->timezone('America/Chicago');
        $schedule->command('command:work-order-tracker-daily')
            ->weekdays()
            ->dailyAt('09:30')
            ->timezone('America/Chicago')
            ->withoutOverlapping();
        $schedule->command('command:daily-texas-sales-whatsapp')
            ->weekdays()
            ->dailyAt('20:00')
            ->timezone('America/Chicago')
            ->withoutOverlapping();
        $schedule->command('command:sync-zoho-customer')->daily();






//        $schedule->command('command:sync-customers-to-pfs')->hourly();
//        $schedule->command('command:sync-shipping-addresses-to-pfs')->hourly();
    //    $schedule->command('command:send-order-pfs')->everyMinute();
















        //        $schedule->command('shipment:alert')->dailyAt('03:24')->timezone('Asia/Karachi');
        //        $schedule->command('shipment:alert')->dailyAt('20:15')->timezone('Asia/Karachi');
        //        $schedule->command('command:send-cartons-for-tracking')->daily();

        // its used



    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
