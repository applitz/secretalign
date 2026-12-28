<?php

namespace App\Console\Commands;

use App\Support\Countries;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cleans up users.country values typed before the country picker existed
 * ("UK", "Nederland", "EGYPT" ...) to the names in config/countries.php.
 *
 *   php artisan countries:normalize          # dry run: shows what would change
 *   php artisan countries:normalize --apply  # writes the changes
 *
 * Values it cannot match are listed and left untouched; the forms keep
 * accepting them until the user re-selects a country.
 */
class NormalizeCountries extends Command
{
    protected $signature = 'countries:normalize {--apply : Write the changes (default is a dry run)}';

    protected $description = 'Map free-text users.country values to the standard country list';

    public function handle()
    {
        $apply = (bool) $this->option('apply');

        // Group in PHP, not SQL: MySQL's collation treats "ROMANIA" and "Romania"
        // as equal and would hide the variants we want to fix.
        $values = DB::table('users')
            ->whereNotNull('country')
            ->where('country', '!=', '')
            ->pluck('country', 'id')
            ->groupBy(fn ($country) => $country, true);

        $changes = [];
        $unknown = [];
        $updates = [];

        foreach ($values as $saved => $users) {
            $saved = (string) $saved;
            $canonical = Countries::normalize($saved);
            if ($canonical === null) {
                $unknown[] = [$saved, $users->count()];
            } elseif ($canonical !== $saved) {
                $changes[] = [$saved, $canonical, $users->count()];
                $updates[] = [$users->keys()->all(), $canonical];
            }
        }

        if ($changes) {
            $this->table(['Saved value', 'Becomes', 'Users'], $changes);
        } else {
            $this->info('Nothing to change: every known value already matches the list.');
        }

        if ($unknown) {
            $this->warn('Not recognised (left as they are, fix by hand or add an alias in config/countries.php):');
            $this->table(['Saved value', 'Users'], $unknown);
        }

        if (!$apply) {
            $this->line('Dry run only. Re-run with --apply to save.');
            return 0;
        }

        DB::transaction(function () use ($updates) {
            foreach ($updates as [$ids, $country]) {
                DB::table('users')->whereIn('id', $ids)->update(['country' => $country]);
            }
        });

        $this->info(count($changes) . ' value(s) updated.');

        return 0;
    }
}
