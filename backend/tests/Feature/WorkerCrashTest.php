<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\SlowRunWorkflow;
use Tests\TestCase;

class WorkerCrashTest extends TestCase
{
    use DatabaseTruncation;

    private const RETRY_AFTER = 3;

    protected function tearDown(): void
    {
        DB::table('users')->delete();
        DB::table('jobs')->delete();
        DB::table('failed_jobs')->delete();

        parent::tearDown();
    }

    public function test_a_worker_killed_in_the_middle_of_a_run_loses_nothing_and_duplicates_nothing(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => self::RETRY_AFTER]);

        $workflowId = DB::table('workflows')->insertGetId([
            'user_id' => User::factory()->create()->id,
            'name' => 'Mail du week-end',
        ]);
        $runId = DB::table('runs')->insertGetId(['workflow_id' => $workflowId]);
        SlowRunWorkflow::dispatch($runId);

        $worker = new Process(
            ['php', 'artisan', 'queue:work', '--once'],
            base_path(),
            [
                'DB_DATABASE' => config('database.connections.pgsql.database'),
                'QUEUE_CONNECTION' => 'database',
                'DB_QUEUE_RETRY_AFTER' => self::RETRY_AFTER,
                'SLOW_JOB_SECONDS' => 60,
            ],
        );
        $worker->start();
        $this->waitForStatus($runId, 'running', $worker);

        $worker->signal(SIGKILL);
        $worker->wait();

        $this->assertDatabaseHas('runs', ['id' => $runId, 'status' => 'running']);
        $this->assertDatabaseCount('jobs', 1);

        sleep(self::RETRY_AFTER + 1);
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertDatabaseHas('runs', ['id' => $runId, 'status' => 'succeeded']);
        $this->assertDatabaseCount('runs', 1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function waitForStatus(int $runId, string $status, Process $worker): void
    {
        for ($i = 0; $i < 100; $i++) {
            if (DB::table('runs')->where('id', $runId)->value('status') === $status) {
                return;
            }

            usleep(100_000);
        }

        $this->fail("The run never reached the status {$status}. Worker output: {$worker->getOutput()}{$worker->getErrorOutput()}");
    }
}
