<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GuestCleanup extends Command
{
    protected $signature = 'guests:cleanup {--hours=2 : Delete offline guests older than this many hours}';

    protected $description = 'Delete stale throwaway guest accounts and their dependent rows';

    /** Per-user child tables a guest can populate, cleared before the users row. */
    private const CHILD_TABLES = [
        'users_settings',
        'users_currency',
        'economy_credit_log',
    ];

    public function handle(): int
    {
        $cutoff = time() - ((int) $this->option('hours') * 3600);

        // Only offline guests past the age threshold — never touch a connected/just-created session.
        // NOTE: users.online is enum('0','1','2'); match the STRING '0', not bool/int 0
        // (int 0 matches enum index 0, i.e. nothing).
        $ids = User::query()
            ->where('is_guest', true)
            ->where('online', '0')
            ->where('account_created', '<', $cutoff)
            ->pluck('id')
            ->all();

        if (empty($ids)) {
            $this->info('No stale guests to remove.');

            return self::SUCCESS;
        }

        foreach (self::CHILD_TABLES as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('user_id', $ids)->delete();
            }
        }

        $deleted = User::whereIn('id', $ids)->delete();

        $this->info("Removed {$deleted} stale guest account(s).");

        return self::SUCCESS;
    }
}
