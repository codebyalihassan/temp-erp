<?php

namespace App\Console\Commands;

use App\Services\ColorwingPackingListShipNotifyService;
use Illuminate\Console\Command;

/**
 * Backfill from Print247 ERP (pushes Ship status to ColorWing portal).
 *
 * php artisan colorwing:sync-shipped-packing-lists
 * php artisan colorwing:sync-shipped-packing-lists --dry-run
 * php artisan colorwing:sync-shipped-packing-lists --limit=50
 */
class SyncColorwingPackingListShipStatus extends Command
{
    protected $signature = 'colorwing:sync-shipped-packing-lists
                            {--dry-run : List matches without calling ColorWing}
                            {--limit=0 : Max packing lists to process (0 = all)}';

    protected $description = 'Sync already-shipped ColorWing packing lists to portal Ship status';

    public function handle(ColorwingPackingListShipNotifyService $notifier): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));

        $lists = $notifier->allShippedColorwingPackingLists($limit);
        $total = $lists->count();

        if ($total === 0) {
            $this->info('No shipped ColorWing packing lists found.');
            return 0;
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Found {$total} packing list(s).");

        $ok = 0;
        $fail = 0;

        foreach ($lists as $list) {
            $label = ($list->packing_ref ?? ('#' . $list->id)) . ' (id ' . $list->id . ')';

            if ($dryRun) {
                $this->line('  would sync: ' . $label);
                $ok++;
                continue;
            }

            $result = $notifier->notifyShipped($list);
            if (!empty($result['ok'])) {
                $this->line('  synced: ' . $label . (!empty($result['message']) ? ' — ' . $result['message'] : ''));
                $ok++;
            } else {
                $this->error('  failed: ' . $label . ' — ' . ($result['message'] ?? 'unknown'));
                $fail++;
            }
        }

        $this->info("Done. ok={$ok} fail={$fail}");

        return $fail > 0 ? 1 : 0;
    }
}
