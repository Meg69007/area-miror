<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Engine\Hooks\EventRecorder;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    private int $workflowId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database', 'retention.days' => 30]);

        $this->workflowId = DB::table('workflows')->insertGetId([
            'user_id' => User::factory()->create()->id,
            'name' => 'Mail du week-end',
        ]);
    }

    public function test_old_finished_runs_are_deleted_with_their_steps(): void
    {
        $oldRun = $this->addRun(now()->subDays(31), now()->subDays(31));
        DB::table('node_runs')->insert(['run_id' => $oldRun, 'node_ref' => 'trigger', 'status' => 'succeeded']);

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertDatabaseMissing('runs', ['id' => $oldRun]);
        $this->assertDatabaseCount('node_runs', 0);
    }

    public function test_recent_runs_are_kept(): void
    {
        $recentRun = $this->addRun(now()->subDays(29), now()->subDays(29));

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertDatabaseHas('runs', ['id' => $recentRun]);
    }

    public function test_unfinished_runs_are_never_deleted(): void
    {
        $stuckRun = $this->addRun(now()->subDays(60), null);

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertDatabaseHas('runs', ['id' => $stuckRun]);
    }

    public function test_old_event_content_is_erased_but_the_event_is_still_never_processed_twice(): void
    {
        $recorder = new EventRecorder;
        $recorder->record($this->workflowId, [['id' => 'mail-1', 'payload' => ['subject' => 'Privé']]], ['last' => 'mail-1']);
        DB::table('hook_events')->update(['created_at' => now()->subDays(31)]);
        DB::table('runs')->update(['finished_at' => now()->subDays(31), 'status' => 'succeeded']);

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertSame('{}', DB::table('hook_events')->value('payload'));
        $this->assertSame(0, $recorder->record($this->workflowId, [['id' => 'mail-1', 'payload' => []]], ['last' => 'mail-1']));
    }

    public function test_the_content_of_an_event_still_waiting_to_run_is_kept(): void
    {
        $eventId = DB::table('hook_events')->insertGetId([
            'workflow_id' => $this->workflowId,
            'external_id' => 'mail-1',
            'payload' => '{"subject": "Privé"}',
            'created_at' => now()->subDays(31),
        ]);
        DB::table('runs')->insert(['workflow_id' => $this->workflowId, 'hook_event_id' => $eventId]);

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertSame(['subject' => 'Privé'], json_decode(DB::table('hook_events')->value('payload'), true));
    }

    public function test_old_failed_jobs_are_deleted(): void
    {
        $this->addFailedJob('00000000-0000-0000-0000-000000000001', now()->subDays(31));
        $this->addFailedJob('00000000-0000-0000-0000-000000000002', now()->subDays(1));

        $this->artisan('runs:purge')->assertSuccessful();

        $this->assertDatabaseCount('failed_jobs', 1);
    }

    public function test_the_purge_runs_every_day(): void
    {
        $purge = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains($event->command, 'runs:purge'));

        $this->assertNotNull($purge);
        $this->assertSame('0 0 * * *', $purge->expression);
    }

    private function addRun(CarbonInterface $createdAt, ?CarbonInterface $finishedAt): int
    {
        return DB::table('runs')->insertGetId([
            'workflow_id' => $this->workflowId,
            'status' => $finishedAt === null ? 'running' : 'succeeded',
            'created_at' => $createdAt,
            'finished_at' => $finishedAt,
        ]);
    }

    private function addFailedJob(string $uuid, CarbonInterface $failedAt): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'Google is down',
            'failed_at' => $failedAt,
        ]);
    }
}
