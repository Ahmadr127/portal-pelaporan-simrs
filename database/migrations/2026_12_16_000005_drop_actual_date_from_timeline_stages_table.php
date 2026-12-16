<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap timeline tidak lagi memiliki field realisasi (actual_date).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('timeline_stages', 'actual_date')) {
            return;
        }

        Schema::table('timeline_stages', function (Blueprint $table) {
            $table->dropColumn('actual_date');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('timeline_stages', 'actual_date')) {
            return;
        }

        Schema::table('timeline_stages', function (Blueprint $table) {
            $table->date('actual_date')->nullable();
        });
    }
};
