<?php

namespace Modules\Connectors\Google;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Action (Google): "A mail was received on the weekend".
 *
 * Polled by the scheduler. Returns the mails received in the inbox since the
 * last check, on a Saturday or a Sunday in the configured timezone.
 */
class WeekendMailReceived
{
    /** Gmail returns at most this many mails per check. */
    private const MAX_RESULTS = 50;

    public function __construct(private readonly GoogleClient $google) {}

    /**
     * `id` is the Gmail message id: unique and stable, it lets the engine
     * never handle the same mail twice. `data` feeds `{{trigger.x}}`.
     *
     * @return list<array{id: string, occurred_at: string, data: array<string, string>}>
     */
    public function check(int $userId, CarbonInterface $since): array
    {
        // "after:" takes a Unix timestamp (seconds).
        $query = http_build_query([
            'q' => 'in:inbox after:'.$since->getTimestamp(),
            'maxResults' => self::MAX_RESULTS,
        ]);
        $list = $this->google->send($userId, 'GET', GoogleClient::GMAIL.'/messages?'.$query);

        $events = [];

        foreach ($list['messages'] ?? [] as $ref) {
            $mail = $this->google->send($userId, 'GET', GoogleClient::GMAIL.'/messages/'.$ref['id']
                // Repeated key: Gmail expects metadataHeaders=From&metadataHeaders=Subject...
                .'?format=metadata&metadataHeaders=From&metadataHeaders=Subject&metadataHeaders=Message-ID');

            $receivedAt = CarbonImmutable::createFromTimestampMs((int) $mail['internalDate'])
                ->setTimezone(config('connectors.timezone'));

            if (! $receivedAt->isWeekend() || $receivedAt->lessThanOrEqualTo($since)) {
                continue;
            }

            $headers = $this->headers($mail);
            [$fromName, $fromEmail] = $this->parseAddress($headers['from'] ?? '');

            $events[] = [
                'id' => $mail['id'],
                'occurred_at' => $receivedAt->toIso8601String(),
                'data' => [
                    'message_id' => $headers['message-id'] ?? '',
                    'thread_id' => $mail['threadId'] ?? '',
                    'from' => $headers['from'] ?? '',
                    'from_name' => $fromName,
                    'from_email' => $fromEmail,
                    'subject' => $headers['subject'] ?? '',
                    'snippet' => html_entity_decode($mail['snippet'] ?? '', ENT_QUOTES | ENT_HTML5),
                    'received_at' => $receivedAt->toIso8601String(),
                ],
            ];
        }

        // Gmail lists newest first: give the events in the order they happened.
        usort($events, fn ($a, $b) => strcmp($a['occurred_at'], $b['occurred_at']));

        return $events;
    }

    /**
     * @param  array<string, mixed>  $mail
     * @return array<string, string> lowercase header name => value
     */
    private function headers(array $mail): array
    {
        $headers = [];

        foreach ($mail['payload']['headers'] ?? [] as $header) {
            $headers[strtolower($header['name'])] = $header['value'];
        }

        return $headers;
    }

    /**
     * "Alice Martin <alice@example.com>" => ["Alice Martin", "alice@example.com"]
     *
     * @return array{0: string, 1: string}
     */
    private function parseAddress(string $from): array
    {
        if (preg_match('/^\s*"?([^"<]*?)"?\s*<([^>]+)>\s*$/', $from, $m)) {
            return [trim($m[1]), strtolower(trim($m[2]))];
        }

        return ['', strtolower(trim($from))];
    }
}
