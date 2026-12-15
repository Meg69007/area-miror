<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeOldRuns extends Command
{
    protected $signature = 'runs:purge';

    protected $description = 'Delete old runs and old event content';

    /**
     * Delete what is older than the retention delay.
     */
    public function handle(): void
    {
        $limit = now()->subDays(config('retention.days'));

        $runs = DB::table('runs')->where('finished_at', '<', $limit)->delete();

        $events = DB::table('hook_events')
            ->where('created_at', '<', $limit)
            ->where('payload', '!=', '{}')
            ->whereNotIn('id', DB::table('runs')->whereNotNull('hook_event_id')->select('hook_event_id'))
            ->update(['payload' => '{}']);

        $failedJobs = DB::table('failed_jobs')->where('failed_at', '<', $limit)->delete();

        $this->info("$runs runs supprimés, $events événements vidés, $failedJobs jobs en échec supprimés");
    }
}
