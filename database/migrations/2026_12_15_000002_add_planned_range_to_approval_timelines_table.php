<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_timelines', function (Blueprint $table) {
            // Mode rentang tanggal (start-end). Mode tanggal tunggal (hari H)
            // tetap memakai kolom planned_date yang sudah ada.
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('approval_timelines', function (Blueprint $table) {
            $table->dropColumn(['planned_start_date', 'planned_end_date']);
        });
    }
};
