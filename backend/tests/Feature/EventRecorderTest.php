<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Engine\Hooks\EventRecorder;
use Tests\TestCase;

class EventRecorderTest extends TestCase
{
    use RefreshDatabase;

    private int $workflowId;

    private EventRecorder $recorder;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);

        $this->workflowId = DB::table('workflows')->insertGetId([
            'user_id' => User::factory()->create()->id,
            'name' => 'Mail du week-end',
        ]);

        $this->recorder = new EventRecorder;
    }

    public function test_a_new_event_creates_one_run_and_one_job(): void
    {
        $newEvents = $this->recorder->record($this->workflowId, [$this->mail('mail-1')], ['last' => 'mail-1']);

        $this->assertSame(1, $newEvents);
        $this->assertDatabaseCount('hook_events', 1);
        $this->assertDatabaseHas('runs', ['workflow_id' => $this->workflowId, 'status' => 'queued']);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_an_event_seen_again_is_ignored(): void
    {
        $this->recorder->record($this->workflowId, [$this->mail('mail-1')], ['last' => 'mail-1']);

        $newEvents = $this->recorder->record($this->workflowId, [$this->mail('mail-1')], ['last' => 'mail-1']);

        $this->assertSame(0, $newEvents);
        $this->assertDatabaseCount('hook_events', 1);
        $this->assertDatabaseCount('runs', 1);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_a_duplicate_in_the_same_batch_is_ignored(): void
    {
        $newEvents = $this->recorder->record(
            $this->workflowId,
            [$this->mail('mail-1'), $this->mail('mail-2'), $this->mail('mail-1')],
            ['last' => 'mail-2'],
        );

        $this->assertSame(2, $newEvents);
        $this->assertDatabaseCount('runs', 2);
        $this->assertDatabaseCount('jobs', 2);
    }

    public function test_the_last_seen_item_is_saved(): void
    {
        $this->assertNull($this->recorder->cursor($this->workflowId));

        $this->recorder->record($this->workflowId, [$this->mail('mail-1')], ['last' => 'mail-1']);
        $this->recorder->record($this->workflowId, [$this->mail('mail-2')], ['last' => 'mail-2']);

        $this->assertSame(['last' => 'mail-2'], $this->recorder->cursor($this->workflowId));
        $this->assertDatabaseCount('hook_states', 1);
    }

    public function test_a_crash_saves_nothing(): void
    {
        $crashed = false;

        try {
            $this->recorder->record($this->workflowId, [$this->mail('mail-1'), $this->mail(null)], ['last' => 'mail-2']);
        } catch (QueryException) {
            $crashed = true;
        }

        $this->assertTrue($crashed);
        $this->assertDatabaseCount('hook_events', 0);
        $this->assertDatabaseCount('runs', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertNull($this->recorder->cursor($this->workflowId));
    }

    private function mail(?string $id): array
    {
        return ['id' => $id, 'payload' => ['from' => 'boss@example.com', 'subject' => 'Urgent']];
    }
}
