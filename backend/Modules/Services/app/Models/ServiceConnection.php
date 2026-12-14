<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Services\Enums\Provider;

/**
 * The link between an AREA user and their account on a service.
 *
 * @property int $id
 * @property int $user_id
 * @property Provider $provider
 * @property string|null $provider_user_id
 * @property string|null $provider_email
 * @property string $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $expires_at
 * @property list<string> $scopes
 * @property string $status
 */
class ServiceConnection extends Model
{
    public const STATUS_CONNECTED = 'connected';

    public const STATUS_RECONNECT_REQUIRED = 'reconnect_required';

    protected $fillable = [
        'user_id', 'provider', 'provider_user_id', 'provider_email',
        'access_token', 'refresh_token', 'expires_at', 'scopes', 'status',
    ];

    // Never send the tokens in a JSON response.
    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'provider' => Provider::class,
            // Encrypted with APP_KEY (AES-256): a stolen copy of the database
            // does not reveal the tokens. To align with SEC-CRYPTO (D04).
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'scopes' => 'array',
        ];
    }

    public function needsReconnect(): bool
    {
        return $this->status === self::STATUS_RECONNECT_REQUIRED;
    }
}
