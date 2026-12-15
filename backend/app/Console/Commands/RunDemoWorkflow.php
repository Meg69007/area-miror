<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Connectors\Google\BlockCalendarSlot;
use Modules\Connectors\Google\CreateGmailDraft;
use Modules\Connectors\Google\WeekendMailReceived;
use Modules\Engine\WorkflowRunner;

class RunDemoWorkflow extends Command
{
    protected $signature = 'workflows:run
        {user : AREA user id (Google must be connected)}
        {important : important senders, separated by commas}
        {--days=7 : look at the mails of the last N days}
        {--fake : do not read Gmail, use a made-up mail}';

    protected $description = 'Run the demo workflow once';

    public function handle(WeekendMailReceived $trigger, CreateGmailDraft $draft, BlockCalendarSlot $calendar): int
    {
        $userId = (int) $this->argument('user');
        $important = (string) $this->argument('important');

        $runner = new WorkflowRunner(['draft' => $draft, 'calendar' => $calendar]);

        if ($this->option('fake')) {
            $events = [['data' => ['from_email' => trim(explode(',', $important)[0]), 'subject' => 'Demo mail']]];
        } else {
            $since = CarbonImmutable::now()->subDays((int) $this->option('days'));
            $events = $trigger->check($userId, $since);
        }

        $this->info(count($events).' mail(s) found');

        foreach ($events as $event) {
            $result = $runner->run($this->workflow($important), $userId, $event['data']);

            $this->line($event['data']['subject'].' -> '.$result['status'].' ('.($result['branch'] ?? 'no branch').'), done: '.implode(', ', $result['done']));

            if ($result['error']) {
                $this->error($result['error']);
            }
        }

        return self::SUCCESS;
    }

    private function workflow(string $important): array
    {
        $draftParams = [
            'to' => '{{ trigger.from_email }}',
            'subject' => 'Re: {{ trigger.subject }}',
            'body' => 'Hello, I will answer you on Monday.',
        ];

        return [
            'condition' => [
                'value' => '{{ trigger.from_email }}',
                'in' => $important,
                'then' => [
                    ['id' => 'draft', 'type' => 'draft', 'params' => $draftParams],
                    ['id' => 'calendar', 'type' => 'calendar', 'params' => ['title' => 'Answer: {{ trigger.subject }}']],
                ],
                'else' => [
                    ['id' => 'draft_only', 'type' => 'draft', 'params' => $draftParams],
                ],
            ],
        ];
    }
}
