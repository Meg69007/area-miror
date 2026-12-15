<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Engine\Jobs\RunWorkflow;
use RuntimeException;
use Tests\TestCase;

class BrokenRunWorkflow extends RunWorkflow
{
    public static bool $broken = true;

    public function handle(): void
    {
        if (self::$broken) {
            throw new RuntimeException('Google is down');
        }
    }
}

class RetryTest extends TestCase
{
    use RefreshDatabase;

    private int $runId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database', 'retry.attempts' => 3, 'retry.delays' => [0, 0]]);
        BrokenRunWorkflow::$broken = true;

        $workflowId = DB::table('workflows')->insertGetId([
            'user_id' => User::factory()->create()->id,
            'name' => 'Mail du week-end',
        ]);
        $this->runId = DB::table('runs')->insertGetId(['workflow_id' => $workflowId]);
    }

    public function test_attempts_and_delays_come_from_the_config(): void
    {
        config(['retry.attempts' => 5, 'retry.delays' => [10, 60, 300]]);

        $job = new RunWorkflow($this->runId);

        $this->assertSame(5, $job->tries());
        $this->assertSame([10, 60, 300], $job->backoff());
    }

    public function test_a_failing_run_is_retried_then_set_aside(): void
    {
        BrokenRunWorkflow::dispatch($this->runId);

        $this->work();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('failed_jobs', 0);

        $this->work();
        $this->work();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertDatabaseHas('runs', ['id' => $this->runId, 'status' => 'failed']);
    }

    public function test_a_run_set_aside_can_be_replayed_once_the_cause_is_fixed(): void
    {
        BrokenRunWorkflow::dispatch($this->runId);
        $this->work();
        $this->work();
        $this->work();

        BrokenRunWorkflow::$broken = false;
        $this->artisan('queue:retry', ['id' => ['all']]);
        $this->work();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true]);
    }
}
