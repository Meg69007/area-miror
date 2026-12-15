<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Services\Models\ServiceConnection;

class ReencryptTokens extends Command
{
    protected $signature = 'tokens:reencrypt';

    protected $description = 'Encrypt all tokens again with the current APP_KEY';

    public function handle(): void
    {
        $connections = ServiceConnection::all();

        foreach ($connections as $connection) {
            DB::table('service_connections')->where('id', $connection->id)->update([
                'access_token' => Crypt::encryptString($connection->access_token),
                'refresh_token' => $connection->refresh_token ? Crypt::encryptString($connection->refresh_token) : null,
            ]);
        }

        $this->info(count($connections).' connexions rechiffrées');
    }
}
