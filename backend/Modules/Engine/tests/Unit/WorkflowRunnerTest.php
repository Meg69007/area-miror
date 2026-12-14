<?php

namespace Modules\Engine\Tests\Unit;

use Modules\Engine\Contracts\Reaction;
use Modules\Engine\WorkflowRunner;
use PHPUnit\Framework\TestCase;

class FakeReaction implements Reaction
{
    public array $calls = [];

    public function __construct(private array $output = [], private bool $broken = false) {}

    public function run(int $userId, array $params): array
    {
        $this->calls[] = $params;

        if ($this->broken) {
            throw new \RuntimeException('service down');
        }

        return $this->output;
    }
}

class WorkflowRunnerTest extends TestCase
{
    private function demo(): array
    {
        return [
            'condition' => [
                'value' => '{{ trigger.from_email }}',
                'in' => 'boss@example.com, rh@example.com',
                'then' => [
                    ['id' => 'node_1', 'type' => 'draft', 'params' => ['subject' => 'Re: {{ trigger.subject }}']],
                    ['id' => 'node_2', 'type' => 'calendar', 'params' => ['title' => 'Answer (draft {{ node_1.draft_id }})']],
                ],
                'else' => [
                    ['id' => 'node_3', 'type' => 'draft', 'params' => ['subject' => 'Re: {{ trigger.subject }}']],
                ],
            ],
        ];
    }

    public function test_important_sender_gets_draft_and_calendar(): void
    {
        $draft = new FakeReaction(['draft_id' => 'd-42']);
        $calendar = new FakeReaction();
        $runner = new WorkflowRunner(['draft' => $draft, 'calendar' => $calendar]);

        $result = $runner->run($this->demo(), 1, ['from_email' => 'boss@example.com', 'subject' => 'Budget']);

        $this->assertSame('succeeded', $result['status']);
        $this->assertSame('then', $result['branch']);
        $this->assertSame(['node_1', 'node_2'], $result['done']);
        $this->assertSame('Re: Budget', $draft->calls[0]['subject']);
        $this->assertSame('Answer (draft d-42)', $calendar->calls[0]['title']);
    }

    public function test_other_sender_gets_only_a_draft(): void
    {
        $draft = new FakeReaction(['draft_id' => 'd-1']);
        $calendar = new FakeReaction();
        $runner = new WorkflowRunner(['draft' => $draft, 'calendar' => $calendar]);

        $result = $runner->run($this->demo(), 1, ['from_email' => 'someone@example.com', 'subject' => 'Hi']);

        $this->assertSame('else', $result['branch']);
        $this->assertSame(['node_3'], $result['done']);
        $this->assertCount(0, $calendar->calls);
    }

    public function test_a_broken_reaction_stops_the_run(): void
    {
        $runner = new WorkflowRunner(['broken' => new FakeReaction([], true), 'draft' => new FakeReaction()]);
        $workflow = ['reactions' => [
            ['id' => 'n1', 'type' => 'broken', 'params' => []],
            ['id' => 'n2', 'type' => 'draft', 'params' => []],
        ]];

        $result = $runner->run($workflow, 1, []);

        $this->assertSame('failed', $result['status']);
        $this->assertSame([], $result['done']);
    }

    public function test_four_reactions_in_a_row(): void
    {
        $draft = new FakeReaction();
        $runner = new WorkflowRunner(['draft' => $draft]);
        $node = fn ($id) => ['id' => $id, 'type' => 'draft', 'params' => []];

        $result = $runner->run(['reactions' => [$node('a'), $node('b'), $node('c'), $node('d')]], 1, []);

        $this->assertSame(['a', 'b', 'c', 'd'], $result['done']);
    }
}