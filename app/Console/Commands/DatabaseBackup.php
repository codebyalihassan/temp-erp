<?php

namespace App\Console\Commands;


use App\EmployeProfile;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Log;
use App\Models\HrmAttendance;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;
use DateTime;

use Carbon\Carbon;
class DatabaseBackup extends Command
{
    use Whatsapp;
    use \App\Traits\DatabaseBackup;

    /**
     * --with-audit / --without-audit control whether audits table is included.
     * --db_name=... limits backup to that database only.
     * Default: with audit, all configured databases.
     */
    protected $signature = 'command:database_backup
                            {--with-audit : Include audits table in dump}
                            {--without-audit : Exclude audits table from dump}
                            {--db_name= : Backup only this database name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup databases, zip, and upload to remote (date/database folder)';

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
        $withAudit = !$this->option('without-audit');
        $modeLabel = $withAudit ? 'with_audit' : 'without_audit';
        $dbName = trim((string) $this->option('db_name'));

        $query = \App\DatabaseBackup::query();
        if ($dbName !== '') {
            $query->where('db_name', $dbName);
        }

        $records = (clone $query)->where('status', 0)->get();
        if ($records->isEmpty()) {
            // Reset and take matching rows if none pending (e.g. when change_status hasn't run yet)
            $records = (clone $query)->get();
            if ($dbName !== '' && $records->isEmpty()) {
                $this->error("No database configured with db_name [{$dbName}].");
                return 1;
            }
            foreach ($records as $row) {
                $row->status = 0;
                $row->save();
            }
            $records = (clone $query)->where('status', 0)->get();
        }

        if ($records->isEmpty()) {
            $this->info('No databases configured for backup.');
            return 0;
        }

        $scope = $dbName !== '' ? "db={$dbName}" : 'all_dbs';
        \Log::info("database_backup cron started ({$modeLabel}, {$scope})");

        $messages = [];
        foreach ($records as $data) {
            $data->status = 1;
            $data->save();

            $database = $data->db_name;
            $message = $this->backup_db($database, $data, $withAudit);
            $messages[] = $message;
            $this->info($message);

            $data->status = 2;
            $data->save();
        }

        return implode("\n", $messages);
    }
}
