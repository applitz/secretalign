<?php

namespace App\Console\Commands;

use App\Support\DoctorTier;
use Illuminate\Console\Command;

class RefreshDoctorTiers extends Command
{
    protected $signature = 'tiers:refresh';

    protected $description = 'Update the shown tier of doctors whose tier follows their cases per year';

    public function handle()
    {
        $this->info(DoctorTier::refresh() . ' tier(s) changed.');

        return self::SUCCESS;
    }
}
