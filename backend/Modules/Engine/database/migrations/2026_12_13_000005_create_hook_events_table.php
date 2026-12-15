<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('external_id');
            $table->jsonb('payload');
            $table->timestamps();

            $table->unique(['workflow_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hook_events');
    }
};
