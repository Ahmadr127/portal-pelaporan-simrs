<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaint_reports', function (Blueprint $table) {
            $table->string('status', 30)->default('submitted')->index();
            $table->text('harapan_solusi')->nullable();
        });

        Schema::create('complaint_report_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_report_id')
                ->constrained('complaint_reports')
                ->cascadeOnDelete();
            $table->string('action', 30)->default('status');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable()->index();
            $table->text('note')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['complaint_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_report_status_histories');

        Schema::table('complaint_reports', function (Blueprint $table) {
            $table->dropColumn(['status', 'harapan_solusi']);
        });
    }
};
