<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    private int $workflowId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userId = User::factory()->create()->id;
        $this->workflowId = DB::table('workflows')->insertGetId([
            'user_id' => $this->userId,
            'name' => 'Mail du week-end',
        ]);

        $this->addNode('trigger', 'trigger', 'google.weekend_mail', 'main', 0);
    }

    public function test_a_valid_workflow_is_accepted(): void
    {
        $this->addNode('node_1', 'condition', null, 'main', 1);
        $this->addNode('node_2', 'reaction', 'google.draft', 'then', 0);
        $this->addNode('node_3', 'reaction', 'google.calendar', 'then', 1);
        $this->addNode('node_4', 'reaction', 'google.draft', 'else', 0);

        $this->assertDatabaseCount('workflow_nodes', 5);
    }

    public function test_a_workflow_has_only_one_trigger(): void
    {
        $this->assertRejected(fn () => $this->addNode('node_1', 'trigger', 'google.weekend_mail', 'main', 0));
    }

    public function test_the_trigger_is_always_first_on_the_main_branch(): void
    {
        DB::table('workflow_nodes')->delete();

        $this->assertRejected(fn () => $this->addNode('trigger', 'trigger', 'google.weekend_mail', 'then', 0));
        $this->assertRejected(fn () => $this->addNode('trigger', 'trigger', 'google.weekend_mail', 'main', 1));
    }

    public function test_a_workflow_has_at_most_one_condition(): void
    {
        $this->addNode('node_1', 'condition', null, 'main', 1);

        $this->assertRejected(fn () => $this->addNode('node_2', 'condition', null, 'main', 2));
    }

    public function test_a_condition_is_never_inside_a_branch(): void
    {
        $this->assertRejected(fn () => $this->addNode('node_1', 'condition', null, 'then', 0));
    }

    public function test_two_nodes_cannot_share_the_same_place(): void
    {
        $this->addNode('node_1', 'reaction', 'google.draft', 'main', 1);

        $this->assertRejected(fn () => $this->addNode('node_2', 'reaction', 'google.calendar', 'main', 1));
    }

    public function test_two_nodes_cannot_share_the_same_name(): void
    {
        $this->addNode('node_1', 'reaction', 'google.draft', 'main', 1);

        $this->assertRejected(fn () => $this->addNode('node_1', 'reaction', 'google.calendar', 'main', 2));
    }

    public function test_unknown_values_are_rejected(): void
    {
        $this->assertRejected(fn () => $this->addNode('node_1', 'other', 'google.draft', 'main', 1));
        $this->assertRejected(fn () => $this->addNode('node_1', 'reaction', 'google.draft', 'side', 0));
        $this->assertRejected(fn () => DB::table('runs')->insert(['workflow_id' => $this->workflowId, 'status' => 'done']));
    }

    public function test_the_same_event_is_saved_only_once(): void
    {
        $event = ['workflow_id' => $this->workflowId, 'external_id' => 'mail-42', 'payload' => '{}'];

        DB::table('hook_events')->insert($event);

        $this->assertRejected(fn () => DB::table('hook_events')->insert($event));
    }

    public function test_a_service_is_connected_only_once_per_user(): void
    {
        $connection = ['user_id' => $this->userId, 'provider' => 'google', 'access_token' => 'x', 'scopes' => '[]'];

        DB::table('service_connections')->insert($connection);

        $this->assertRejected(fn () => DB::table('service_connections')->insert($connection));
    }

    public function test_deleting_a_user_deletes_all_their_data(): void
    {
        $eventId = DB::table('hook_events')->insertGetId(['workflow_id' => $this->workflowId, 'external_id' => 'mail-42', 'payload' => '{}']);
        $runId = DB::table('runs')->insertGetId(['workflow_id' => $this->workflowId, 'hook_event_id' => $eventId]);
        DB::table('node_runs')->insert(['run_id' => $runId, 'node_ref' => 'trigger', 'status' => 'succeeded']);
        DB::table('hook_states')->insert(['workflow_id' => $this->workflowId]);
        DB::table('service_connections')->insert(['user_id' => $this->userId, 'provider' => 'google', 'access_token' => 'x', 'scopes' => '[]']);

        User::destroy($this->userId);

        foreach (['workflows', 'workflow_nodes', 'hook_states', 'hook_events', 'runs', 'node_runs', 'service_connections'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    private function addNode(string $ref, string $kind, ?string $component, string $branch, int $position): void
    {
        DB::table('workflow_nodes')->insert([
            'workflow_id' => $this->workflowId,
            'ref' => $ref,
            'kind' => $kind,
            'component' => $component,
            'branch' => $branch,
            'position' => $position,
        ]);
    }

    private function assertRejected(callable $insert): void
    {
        try {
            DB::transaction($insert);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The database accepted a row it should refuse.');
    }
}
