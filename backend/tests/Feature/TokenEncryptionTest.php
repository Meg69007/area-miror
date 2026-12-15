<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Services\Models\ServiceConnection;
use Tests\TestCase;

class TokenEncryptionTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'ya29.secret-google-token';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useKeys($this->newKey());
    }

    public function test_the_app_reads_the_token_but_the_database_only_has_ciphertext(): void
    {
        $connection = $this->connect();

        $this->assertSame(self::TOKEN, $connection->fresh()->access_token);
        $this->assertStringNotContainsString(self::TOKEN, $this->rawToken());
    }

    public function test_the_token_is_encrypted_with_an_authenticated_cipher(): void
    {
        $this->connect();

        $payload = json_decode(base64_decode($this->rawToken()), true);

        $this->assertSame('AES-256-CBC', config('app.cipher'));
        $this->assertNotEmpty($payload['mac']);
    }

    public function test_tokens_are_never_in_the_json(): void
    {
        $json = $this->connect()->toJson();

        $this->assertStringNotContainsString('access_token', $json);
        $this->assertStringNotContainsString('refresh_token', $json);
    }

    public function test_a_modified_token_is_refused(): void
    {
        $this->connect();

        $payload = json_decode(base64_decode($this->rawToken()), true);
        $value = base64_decode($payload['value']);
        $value[0] = chr(ord($value[0]) ^ 1);
        $payload['value'] = base64_encode($value);
        DB::table('service_connections')->update(['access_token' => base64_encode(json_encode($payload))]);

        $this->expectException(DecryptException::class);

        ServiceConnection::first()->access_token;
    }

    public function test_the_reencrypt_command_moves_every_token_to_the_new_key(): void
    {
        $oldKey = config('app.key');
        $first = $this->connect();
        $second = $this->connect();

        $this->useKeys($this->newKey(), [$oldKey]);
        $this->artisan('tokens:reencrypt')->assertSuccessful();

        $this->useKeys(config('app.key'));
        $this->assertSame(self::TOKEN, $first->fresh()->access_token);
        $this->assertSame(self::TOKEN, $second->fresh()->access_token);
    }

    public function test_an_old_key_alone_cannot_read_tokens_moved_to_a_new_key(): void
    {
        $oldKey = config('app.key');
        $connection = $this->connect();

        $this->useKeys($this->newKey(), [$oldKey]);
        $this->artisan('tokens:reencrypt')->assertSuccessful();

        $this->useKeys($oldKey);
        $this->expectException(DecryptException::class);

        $connection->fresh()->access_token;
    }

    public function test_a_missing_key_is_refused(): void
    {
        $this->useKeys('');

        $this->expectException(MissingAppKeyException::class);

        $this->connect();
    }

    private function connect(): ServiceConnection
    {
        return ServiceConnection::create([
            'user_id' => User::factory()->create()->id,
            'provider' => 'google',
            'access_token' => self::TOKEN,
            'scopes' => [],
        ]);
    }

    private function rawToken(): string
    {
        return DB::table('service_connections')->value('access_token');
    }

    private function useKeys(string $key, array $previousKeys = []): void
    {
        config(['app.key' => $key, 'app.previous_keys' => $previousKeys]);
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
    }

    private function newKey(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }
}
