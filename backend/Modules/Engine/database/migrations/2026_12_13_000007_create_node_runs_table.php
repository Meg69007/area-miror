<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('node_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained()->cascadeOnDelete();
            $table->string('node_ref');
            $table->string('status');
            $table->jsonb('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE node_runs ADD CHECK (status IN ('succeeded', 'failed', 'skipped'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('node_runs');
    }
};
