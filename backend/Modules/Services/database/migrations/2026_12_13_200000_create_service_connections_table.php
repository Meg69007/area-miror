<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            // Which account of the service is linked (e.g. the Google account id).
            $table->string('provider_user_id')->nullable();
            $table->string('provider_email')->nullable();
            // Encrypted by the model: text, because ciphertext is longer than the token.
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('scopes');
            // connected | reconnect_required
            $table->string('status')->default('connected');
            $table->timestamps();

            $table->unique(['user_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_connections');
    }
};
