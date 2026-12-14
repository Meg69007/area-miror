<?php

namespace Modules\Services\Exceptions;

use Modules\Services\Enums\Provider;
use RuntimeException;

/**
 * The service is not connected, or its access was revoked or expired:
 * the user must connect it again. Retrying will not help.
 */
class ReconnectRequired extends RuntimeException
{
    public function __construct(public readonly int $userId, public readonly Provider $provider, string $reason = '')
    {
        parent::__construct(trim("User {$userId} must reconnect {$provider->value}. {$reason}"));
    }
}
