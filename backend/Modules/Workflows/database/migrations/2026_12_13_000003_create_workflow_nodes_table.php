<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('ref');
            $table->string('kind');
            $table->string('component')->nullable();
            $table->string('branch')->default('main');
            $table->unsignedInteger('position');
            $table->jsonb('config')->default('{}');
            $table->timestamps();

            $table->unique(['workflow_id', 'ref']);
            $table->unique(['workflow_id', 'branch', 'position']);
        });

        // Workflow rules checked by the database
        DB::statement("ALTER TABLE workflow_nodes ADD CHECK (kind IN ('trigger', 'condition', 'reaction'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CHECK (branch IN ('main', 'then', 'else'))");
        DB::statement("ALTER TABLE workflow_nodes ADD CHECK (kind <> 'trigger' OR (branch = 'main' AND position = 0))");
        DB::statement("ALTER TABLE workflow_nodes ADD CHECK (kind <> 'condition' OR branch = 'main')");
        DB::statement("CREATE UNIQUE INDEX one_trigger ON workflow_nodes (workflow_id) WHERE kind = 'trigger'");
        DB::statement("CREATE UNIQUE INDEX one_condition ON workflow_nodes (workflow_id) WHERE kind = 'condition'");
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_nodes');
    }
};
