<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeline_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('timelines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->foreignId('timeline_category_id')
                ->nullable()
                ->constrained('timeline_categories')
                ->nullOnDelete();
            $table->text('description')->nullable();
            $table->date('target_go_live')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('timeline_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timeline_id')->constrained('timelines')->cascadeOnDelete();
            $table->string('stage_name', 120);
            $table->unsignedInteger('sequence')->default(1);
            $table->date('planned_date')->nullable();
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->date('actual_date')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('note_type', 20)->default('fundamental');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['timeline_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timeline_stages');
        Schema::dropIfExists('timelines');
        Schema::dropIfExists('timeline_categories');
    }
};
