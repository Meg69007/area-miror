<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Modules\Engine\Jobs\RunWorkflow;

class SlowRunWorkflow extends RunWorkflow
{
    public function handle(): void
    {
        DB::table('runs')->where('id', $this->runId)->update(['status' => 'running']);

        sleep((int) env('SLOW_JOB_SECONDS', 0));

        DB::table('runs')->where('id', $this->runId)->update(['status' => 'succeeded', 'finished_at' => now()]);
    }
}
