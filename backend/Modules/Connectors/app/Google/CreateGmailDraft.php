<?php

namespace Modules\Connectors\Google;

use InvalidArgumentException;
use Modules\Engine\Contracts\Reaction;

/**
 * REAction (Google): "Prepare a draft" in Gmail. Nothing is sent: the user
 * reviews the draft and sends it themselves.
 *
 * Parameters: to, subject, body, and optionally thread_id + in_reply_to to
 * answer inside an existing conversation.
 */
class CreateGmailDraft implements Reaction
{
    public function __construct(private readonly GoogleClient $google) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array{draft_id: string}
     */
    public function run(int $userId, array $params): array
    {
        $to = $this->headerValue($params['to'] ?? '');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('"to" must be an e-mail address.');
        }

        $message = ['raw' => $this->base64Url($this->mime($to, $params))];

        if (! empty($params['thread_id'])) {
            $message['threadId'] = (string) $params['thread_id'];
        }

        $draft = $this->google->send($userId, 'POST', GoogleClient::GMAIL.'/drafts', ['message' => $message]);

        return ['draft_id' => $draft['id']];
    }

    /** @param array<string, mixed> $params */
    private function mime(string $to, array $params): string
    {
        $subject = $this->headerValue($params['subject'] ?? '');
        $inReplyTo = $this->headerValue($params['in_reply_to'] ?? '');

        $headers = [
            'To: '.$to,
            // Encoded so accents survive.
            'Subject: =?UTF-8?B?'.base64_encode($subject).'?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        if ($inReplyTo !== '') {
            $headers[] = 'In-Reply-To: '.$inReplyTo;
            $headers[] = 'References: '.$inReplyTo;
        }

        return implode("\r\n", $headers)."\r\n\r\n".chunk_split(base64_encode((string) ($params['body'] ?? '')));
    }

    /**
     * Values may come from another service (e.g. `{{trigger.subject}}`): a line
     * break would let them add their own headers (Bcc...). Remove them.
     */
    private function headerValue(mixed $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', (string) $value));
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
