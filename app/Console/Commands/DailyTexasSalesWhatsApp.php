<?php

namespace App\Console\Commands;

use App\Services\DailyTexasSalesWhatsAppService;
use Illuminate\Console\Command;

class DailyTexasSalesWhatsApp extends Command
{
    protected $signature = 'command:daily-texas-sales-whatsapp
                            {--date= : Texas calendar date Y-m-d}
                            {--dry-run : Print totals without sending}
                            {--no-voice : Send text only}
                            {--force : Send even on Saturday/Sunday}';

    protected $description = 'Send Texas 8AM-6PM quote, invoice, and payment totals to WhatsApp (text + voice)';

    public function handle(DailyTexasSalesWhatsAppService $service): int
    {
        $result = $service->run(
            $this->option('date') ?: null,
            (bool) $this->option('dry-run'),
            ! $this->option('no-voice'),
            (bool) $this->option('force')
        );

        if (! empty($result['skipped'])) {
            $this->warn($result['skip_reason']);
        }

        $this->info($result['text']);
        $this->line('Window: ' . $result['from']->toDateTimeString() . ' → ' . $result['to']->toDateTimeString() . ' America/Chicago');
        $this->info(sprintf(
            'text_sent=%s voice_sent=%s skipped=%s',
            $result['text_sent'] ? 'yes' : 'no',
            $result['voice_sent'] ? 'yes' : 'no',
            ! empty($result['skipped']) ? 'yes' : 'no'
        ));

        if (empty($result['voice_sent']) && ! empty($result['voice_error'])) {
            $this->error('voice_error: ' . $result['voice_error']);
        }

        return 0;
    }
}
