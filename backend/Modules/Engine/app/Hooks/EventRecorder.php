<?php

namespace Modules\Engine\Hooks;

use Illuminate\Support\Facades\DB;
use Modules\Engine\Jobs\RunWorkflow;

class EventRecorder
{
    /**
     * Save new events once and queue a run for each of them.
     */
    public function record(int $workflowId, array $events, array $cursor): int
    {
        return DB::transaction(function () use ($workflowId, $events, $cursor) {
            $count = 0;

            foreach ($events as $event) {
                $added = DB::table('hook_events')->insertOrIgnore([
                    'workflow_id' => $workflowId,
                    'external_id' => $event['id'],
                    'payload' => json_encode($event['payload']),
                    'created_at' => now(),
                ]);

                if ($added == 0) {
                    continue;
                }

                $eventId = DB::table('hook_events')
                    ->where('workflow_id', $workflowId)
                    ->where('external_id', $event['id'])
                    ->value('id');

                $runId = DB::table('runs')->insertGetId([
                    'workflow_id' => $workflowId,
                    'hook_event_id' => $eventId,
                    'created_at' => now(),
                ]);

                RunWorkflow::dispatch($runId);
                $count++;
            }

            DB::table('hook_states')->upsert(
                ['workflow_id' => $workflowId, 'cursor' => json_encode($cursor), 'updated_at' => now()],
                ['workflow_id'],
                ['cursor', 'updated_at'],
            );

            return $count;
        });
    }

    /**
     * Last item seen by the hook.
     */
    public function cursor(int $workflowId): ?array
    {
        $cursor = DB::table('hook_states')->where('workflow_id', $workflowId)->value('cursor');

        return $cursor ? json_decode($cursor, true) : null;
    }
}
