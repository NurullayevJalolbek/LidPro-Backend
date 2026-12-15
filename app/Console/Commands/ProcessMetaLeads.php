<?php

namespace App\Console\Commands;

use App\Services\Leads\MetaLeads;
use Illuminate\Console\Command;

class ProcessMetaLeads extends Command
{
    protected $signature = 'meta:import-leads';

    protected $description = 'Fetch pending Facebook and Instagram Instant Form submissions';

    public function handle(MetaLeads $meta): int
    {
        $this->info('Processed Meta deliveries: '.$meta->process());

        return self::SUCCESS;
    }
}
