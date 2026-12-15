<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hook_event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('queued');
            $table->string('branch_taken')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'created_at']);
        });

        DB::statement("ALTER TABLE runs ADD CHECK (status IN ('queued', 'running', 'succeeded', 'failed'))");
        DB::statement("ALTER TABLE runs ADD CHECK (branch_taken IN ('then', 'else'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('runs');
    }
};
