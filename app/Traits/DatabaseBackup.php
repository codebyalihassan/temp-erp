<?php

namespace App\Traits;

use App\Audit;
use App\AuditBackup;
use App\DbBackupLog;
use App\Log;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Drive;
use Google_Service_Drive_DriveFile;
use PDO;
use ZipArchive;

trait DatabaseBackup
{
    /**
     * Dump DB, zip it, upload to remote server under {date}/{database}.
     *
     * @param  string  $database
     * @param  \App\DatabaseBackup  $data
     * @param  bool  $withAudit  true = include audits table; false = exclude it
     * @return string
     */
    public function backup_db($database, $data, $withAudit = true)
    {
        $mysqlHost = 'localhost';
        $mysqlUser = 'db_backup';
        $mysqlPass = '_i4jL5(MD.1sO5a)';

        $auditSuffix  = $withAudit ? 'with_audit' : 'without_audit';
        $backupFileName = 'backup_' . $database . '_' . $auditSuffix . '_' . date('Y-m-d_H-i-s') . '.sql';
        $zipFileName    = str_replace('.sql', '.zip', $backupFileName);

        // Remote path: date folder → database folder
        $folderName = date('Y-m-d') . '/' . $database;

        $localSql = storage_path('app/' . $backupFileName);
        $localZip = storage_path('app/' . $zipFileName);

        $mysqldump = env('MYSQLDUMP_PATH', 'mysqldump');

        // defaults-extra-file avoids shell-escaping issues with special chars in password
        $defaultsFile = tempnam(sys_get_temp_dir(), 'mysqldump_cn_');
        if ($defaultsFile === false) {
            return "❌ Backup failed for {$database} ({$auditSuffix}): could not create credentials file.";
        }

        file_put_contents(
            $defaultsFile,
            "[client]\nuser={$mysqlUser}\npassword={$mysqlPass}\nhost={$mysqlHost}\n"
        );

        $cmd = [
            $mysqldump,
            '--defaults-extra-file=' . $defaultsFile,
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
        ];

        if (!$withAudit) {
            $cmd[] = '--ignore-table=' . $database . '.audits';
        }

        $cmd[] = $database;

        $stderr = '';
        $exitCode = -1;

        try {
            $descriptorspec = [
                0 => ['pipe', 'r'],
                1 => ['file', $localSql, 'wb'],
                2 => ['pipe', 'w'],
            ];
            $process = proc_open($cmd, $descriptorspec, $pipes, null, null);
            if (!is_resource($process)) {
                return "❌ Backup failed for {$database} ({$auditSuffix}): could not start mysqldump. Check MYSQLDUMP_PATH.";
            }
            fclose($pipes[0]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
        } finally {
            @unlink($defaultsFile);
        }

        if ($exitCode !== 0 || !file_exists($localSql) || filesize($localSql) === 0) {
            @unlink($localSql);
            \Log::error('mysqldump failed', [
                'database' => $database,
                'mode' => $auditSuffix,
                'exit' => $exitCode,
                'stderr' => $stderr,
            ]);
            $hint = $stderr ? (' | ' . trim($stderr)) : '';

            return "❌ Backup failed for {$database} ({$auditSuffix}).{$hint}";
        }

        $zip = new \ZipArchive();
        if ($zip->open($localZip, \ZipArchive::CREATE) === TRUE) {
            $zip->addFile($localSql, basename($localSql));
            $zip->close();
        }
        @unlink($localSql);

        $ip_domain = getFastIp(true);
        $targetUrl = $ip_domain."/dbbackup/upload.php";
        $zipFile   = new \CURLFile($localZip);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $targetUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'file'   => $zipFile,
            'folder' => $folderName,
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        @unlink($localZip);

        if ($error) {
            return "❌ CURL error: " . $error;
        }

        if ($httpCode !== 200) {
            return "❌ Server HTTP $httpCode | Response: " . $response;
        }

        $data->status = 4;
        $data->save();

        return "✅ Uploaded to {$folderName} ({$auditSuffix}): " . $response;
    }

}
