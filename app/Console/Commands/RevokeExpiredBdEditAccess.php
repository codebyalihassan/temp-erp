<?php

namespace App\Console\Commands;

use App\Services\CustomerBdEditAccessService;
use Illuminate\Console\Command;

class RevokeExpiredBdEditAccess extends Command
{
    protected $signature = 'customers:revoke-expired-bd-edit';

    protected $description = 'Set bd_edit=0 when bd_edit_until has passed';

    public function handle(CustomerBdEditAccessService $service): int
    {
        $count = $service->revokeAllExpired();
        if ($count > 0) {
            $this->info("Revoked BD edit access for {$count} customer(s).");
        }

        return self::SUCCESS;
    }
}
