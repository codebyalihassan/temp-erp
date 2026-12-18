<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\EcomSaleRepHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillCustomerEcomm extends Command
{
    protected $signature = 'customers:backfill-ecomm
                            {--dry-run : Preview counts without updating}
                            {--reset : Set e-comm=0 for all before applying}
                            {--check= : Print debug info for one customer id}';

    protected $description = 'Set customers.`e-comm`=1 from FIRST sale_representative ever assigned (audits), not current sale rep';

    public function handle(): int
    {
        if (!Schema::hasColumn('customers', 'e-comm')) {
            $this->error('Column customers.`e-comm` missing. Add it first.');
            return 1;
        }

        $history = app(EcomSaleRepHistory::class);
        $periodsByUser = $history->periodsByUser();
        $liveEcomIds = $history->liveEcomUserIds();
        $liveLookup = array_fill_keys($liveEcomIds, true);

        $this->info('Live e_com_user IDs (' . count($liveEcomIds) . '): ' . implode(', ', $liveEcomIds));
        $this->info('History users with periods: ' . count($periodsByUser));

        if (empty($liveEcomIds) && empty($periodsByUser)) {
            $this->error('No e-com users found (live role + history empty). Aborting.');
            return 1;
        }

        $checkId = (int) $this->option('check');

        $this->info('Building FIRST sale_representative map from audits (not current sale_rep)...');
        $firstSaleRepMeta = $this->buildFirstSaleRepMetaFromAudits();
        $this->info('Customers with first sale_rep found in audits: ' . count($firstSaleRepMeta));

        if ($checkId > 0) {
            $this->debugCustomer($checkId, $history, $periodsByUser, $liveEcomIds, $firstSaleRepMeta);
        }

        $toSet = [];
        $viaHistory = 0;
        $viaLive = 0;

        // Do NOT use Customer::chunkById (model forces ORDER BY id DESC and breaks chunking).
        DB::table('customers')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->select(['id', 'sale_representative', 'created_at'])
            ->chunkById(500, function ($customers) use (
                &$toSet,
                &$viaHistory,
                &$viaLive,
                $firstSaleRepMeta,
                $history,
                $periodsByUser,
                $liveEcomIds,
                $liveLookup
            ) {
                foreach ($customers as $customer) {
                    $customerId = (int) $customer->id;
                    $meta = $firstSaleRepMeta[$customerId] ?? null;

                    // ONLY first sale_rep from audits — never fall back to current (converted) sale_rep
                    $firstSaleRepId = (int) ($meta['sale_rep'] ?? 0);
                    $at = (string) ($meta['at'] ?? $customer->created_at ?? '');

                    if ($firstSaleRepId < 1 || $at === '') {
                        continue;
                    }

                    if (!$history->wasActiveAtUsingMap($firstSaleRepId, $at, $periodsByUser, $liveEcomIds)) {
                        continue;
                    }

                    $toSet[] = $customerId;

                    if (!empty($periodsByUser[$firstSaleRepId]) && !isset($liveLookup[$firstSaleRepId])) {
                        $viaHistory++;
                    } else {
                        $viaLive++;
                    }
                }
            });

        $this->info('Customers to set e-comm=1: ' . count($toSet));
        $this->info("  — first sale_rep was ecom (history only / converted away): {$viaHistory}");
        $this->info("  — first sale_rep was ecom (live or history): {$viaLive}");

        if ($this->option('dry-run')) {
            $this->warn('Dry run — no updates applied.');
            if ($checkId > 0) {
                $this->info('Check id ' . $checkId . ' in toSet: ' . (in_array($checkId, $toSet, true) ? 'YES' : 'NO'));
            }
            return 0;
        }

        if ($this->option('reset')) {
            DB::update('UPDATE `customers` SET `e-comm` = 0');
            $this->info('Reset all customers.`e-comm` to 0.');
        }

        $updated = 0;
        foreach (array_chunk($toSet, 500) as $chunk) {
            $ids = implode(',', array_map('intval', $chunk));
            $updated += DB::update("UPDATE `customers` SET `e-comm` = 1 WHERE `id` IN ({$ids})");
        }

        $summary = DB::selectOne('
            SELECT
                SUM(`e-comm` = 1) AS ecomm_1,
                SUM(`e-comm` = 0) AS ecomm_0,
                COUNT(*) AS total
            FROM `customers`
            WHERE `deleted_at` IS NULL
        ');

        $this->info("Updated rows: {$updated}");
        $this->info(sprintf(
            'Summary — e-comm=1: %s | e-comm=0: %s | total: %s',
            $summary->ecomm_1 ?? 0,
            $summary->ecomm_0 ?? 0,
            $summary->total ?? 0
        ));

        if ($checkId > 0) {
            $row = DB::selectOne(
                'SELECT `id`, `sale_representative`, `e-comm` AS ecomm_flag FROM `customers` WHERE `id` = ?',
                [$checkId]
            );
            $this->info(
                'After update customer ' . $checkId
                . ': e-comm=' . ($row->ecomm_flag ?? 'null')
                . ', current_sale_rep=' . ($row->sale_representative ?? 'null')
                . ', first_sale_rep=' . ($firstSaleRepMeta[$checkId]['sale_rep'] ?? 'n/a')
            );
        }

        return 0;
    }

    /**
     * First sale_representative ever set on the customer (from audits).
     * Looks at created + updated events; takes the earliest audit where
     * new_values.sale_representative is a positive id.
     *
     * @return array<int, array{sale_rep:int, at:string, audit_id:int}>
     */
    private function buildFirstSaleRepMetaFromAudits(): array
    {
        $meta = [];

        // Earliest audit id per customer that introduced sale_representative in new_values
        $firstAuditIds = DB::table('audits')
            ->select('auditable_id', DB::raw('MIN(id) as audit_id'))
            ->where('auditable_type', Customer::class)
            ->whereIn('event', ['created', 'updated'])
            ->whereNotNull('new_values')
            ->whereRaw("JSON_EXTRACT(new_values, '$.sale_representative') IS NOT NULL")
            ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.sale_representative')) AS UNSIGNED) > 0")
            ->groupBy('auditable_id')
            ->pluck('audit_id');

        if ($firstAuditIds->isEmpty()) {
            return [];
        }

        foreach ($firstAuditIds->chunk(500) as $idChunk) {
            $rows = DB::table('audits')
                ->whereIn('id', $idChunk->all())
                ->get(['id', 'auditable_id', 'new_values', 'created_at']);

            foreach ($rows as $row) {
                $values = json_decode($row->new_values ?? '{}', true) ?: [];
                $saleRep = (int) ($values['sale_representative'] ?? 0);
                if ($saleRep < 1) {
                    continue;
                }
                $meta[(int) $row->auditable_id] = [
                    'sale_rep' => $saleRep,
                    'at' => (string) ($row->created_at ?? ''),
                    'audit_id' => (int) $row->id,
                ];
            }
        }

        return $meta;
    }

    private function debugCustomer(
        int $id,
        EcomSaleRepHistory $history,
        array $periodsByUser,
        array $liveEcomIds,
        array $firstSaleRepMeta
    ): void {
        $row = DB::selectOne('
            SELECT `id`, `company_name`, `sale_representative`, `created_at`, `e-comm` AS ecomm_flag, `bd_id`
            FROM `customers` WHERE `id` = ?
        ', [$id]);

        if (!$row) {
            $this->warn("Check: customer {$id} not found.");
            return;
        }

        $currentRep = (int) ($row->sale_representative ?? 0);
        $first = $firstSaleRepMeta[$id] ?? null;
        $firstRep = (int) ($first['sale_rep'] ?? 0);
        $firstAt = (string) ($first['at'] ?? $row->created_at ?? '');

        $this->line('---- DEBUG customer ' . $id . ' ----');
        $this->line('company: ' . ($row->company_name ?? ''));
        $this->line('CURRENT sale_representative: ' . $currentRep . ' (ignore for e-comm — may be converted)');
        $this->line('bd_id: ' . ($row->bd_id ?? 'null'));
        $this->line('FIRST sale_representative (audits): ' . ($firstRep ?: 'NOT FOUND'));
        $this->line('FIRST sale_rep assigned at: ' . ($firstAt ?: 'n/a'));
        $this->line('e-comm now: ' . ($row->ecomm_flag ?? 'null'));

        if ($firstRep > 0) {
            $this->line('first sale_rep in live ecom: ' . (in_array($firstRep, $liveEcomIds, true) ? 'YES' : 'NO'));
            $this->line('first sale_rep history periods: ' . count($periodsByUser[$firstRep] ?? []));
            $this->line('wasActiveAt(first assign): ' . ($history->wasActiveAtUsingMap(
                $firstRep,
                $firstAt,
                $periodsByUser,
                $liveEcomIds
            ) ? 'YES → will set e-comm=1' : 'NO'));
        }

        // Show sale_rep trail from audits
        $trail = DB::table('audits')
            ->where('auditable_type', Customer::class)
            ->where('auditable_id', $id)
            ->whereIn('event', ['created', 'updated'])
            ->whereRaw("JSON_EXTRACT(new_values, '$.sale_representative') IS NOT NULL")
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'event', 'old_values', 'new_values', 'created_at']);

        $this->line('sale_rep audit trail:');
        foreach ($trail as $a) {
            $old = json_decode($a->old_values ?? '{}', true) ?: [];
            $new = json_decode($a->new_values ?? '{}', true) ?: [];
            $this->line(sprintf(
                '  #%s %s @ %s : %s → %s',
                $a->id,
                $a->event,
                $a->created_at,
                $old['sale_representative'] ?? 'null',
                $new['sale_representative'] ?? 'null'
            ));
        }
        $this->line('---------------------------');
    }
}
