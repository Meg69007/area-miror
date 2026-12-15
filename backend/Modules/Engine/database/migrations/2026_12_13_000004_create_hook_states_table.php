<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hook_states', function (Blueprint $table) {
            $table->foreignId('workflow_id')->primary()->constrained()->cascadeOnDelete();
            $table->jsonb('cursor')->nullable();
            $table->timestamp('next_check_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hook_states');
    }
};
