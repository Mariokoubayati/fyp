<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PruneUnverifiedAccounts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'accounts:prune-unverified';

    /**
     * @var string
     */
    protected $description = 'Remove accounts whose university email was never confirmed, so nobody can hold another student\'s address';

    public function handle(): int
    {
        $removed = 0;

        User::query()
            ->whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays(config('unicircle.unverified_days')))
            ->eachById(function (User $user) use (&$removed): void {
                $user->notifications()->delete();
                $user->delete();
                $removed++;
            });

        $this->info("Removed {$removed} unverified account(s).");

        return self::SUCCESS;
    }
}
