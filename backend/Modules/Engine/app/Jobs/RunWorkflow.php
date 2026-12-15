<?php

namespace Modules\Engine\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RunWorkflow implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $runId) {}

    /**
     * Retry settings come from config/retry.php.
     */
    public function tries(): int
    {
        return config('retry.attempts');
    }

    public function backoff(): array
    {
        return config('retry.delays');
    }

    public function handle(): void {}

    /**
     * Mark the run as failed after the last attempt.
     */
    public function failed(): void
    {
        DB::table('runs')->where('id', $this->runId)->update([
            'status' => 'failed',
            'finished_at' => now(),
        ]);
    }
}
