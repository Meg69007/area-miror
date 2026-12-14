<?php

namespace Modules\Connectors\Google;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Modules\Engine\Contracts\Reaction;

/**
 * REAction (Google): "Block a time slot" in the user's main calendar.
 *
 * Parameters: title, start (ISO 8601, optional), duration_minutes (default 30),
 * description (optional). Without start, the slot is put on the next weekday
 * at 9:00: the moment to handle what came in during the weekend.
 */
class BlockCalendarSlot implements Reaction
{
    public function __construct(private readonly GoogleClient $google) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array{event_id: string, link: string, start: string}
     */
    public function run(int $userId, array $params): array
    {
        $timezone = config('connectors.timezone');
        $title = trim((string) ($params['title'] ?? ''));
        $duration = (int) ($params['duration_minutes'] ?? 30);

        if ($title === '') {
            throw new InvalidArgumentException('"title" is required.');
        }
        if ($duration < 5 || $duration > 8 * 60) {
            throw new InvalidArgumentException('"duration_minutes" must be between 5 and 480.');
        }

        $start = empty($params['start'])
            ? $this->nextWeekdayMorning($timezone)
            : CarbonImmutable::parse((string) $params['start'], $timezone);
        $end = $start->addMinutes($duration);

        $event = $this->google->send($userId, 'POST', GoogleClient::CALENDAR.'/calendars/primary/events', [
            'summary' => $title,
            'description' => (string) ($params['description'] ?? ''),
            'start' => ['dateTime' => $start->toIso8601String(), 'timeZone' => $timezone],
            'end' => ['dateTime' => $end->toIso8601String(), 'timeZone' => $timezone],
        ]);

        return [
            'event_id' => $event['id'],
            'link' => $event['htmlLink'] ?? '',
            'start' => $start->toIso8601String(),
        ];
    }

    private function nextWeekdayMorning(string $timezone): CarbonImmutable
    {
        $day = CarbonImmutable::now($timezone)->addDay()->setTime(9, 0);

        while ($day->isWeekend()) {
            $day = $day->addDay();
        }

        return $day;
    }
}
