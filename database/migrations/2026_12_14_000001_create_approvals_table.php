<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('proposal');
            $table->unsignedBigInteger('unit_id')->index(); // db_user.units.id
            $table->string('unit_name', 255)->nullable(); // snapshot nama unit
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->string('priority', 20)->default('medium');
            $table->date('target_go_live')->nullable()->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('go_live_at')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status']);
            $table->index(['status', 'target_go_live']);
        });

        Schema::create('approval_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
            $table->string('stage_name', 120);
            $table->unsignedInteger('sequence')->default(1);
            $table->date('planned_date')->nullable();
            $table->date('actual_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('note_type', 20)->default('fundamental'); // fundamental | alert
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['approval_id', 'sequence']);
        });

        Schema::create('approval_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['approval_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_histories');
        Schema::dropIfExists('approval_timelines');
        Schema::dropIfExists('approvals');
    }
};
