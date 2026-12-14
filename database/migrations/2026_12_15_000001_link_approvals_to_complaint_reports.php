<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Approval bukan lagi pengajuan mandiri, melainkan keputusan atas sebuah
 * pelaporan keluhan. Satu keluhan memiliki tepat satu approval.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            // Satu keluhan = satu approval.
            $table->foreignId('complaint_report_id')
                ->nullable()
                ->after('id')
                ->unique()
                ->constrained('complaint_reports')
                ->cascadeOnDelete();
        });

        // Usulan tidak lagi diisi manual: teks keluhan sudah menjadi usulan.
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropColumn('proposal');
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->text('proposal')->nullable()->after('title');
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->dropUnique(['complaint_report_id']);
            $table->dropConstrainedForeignId('complaint_report_id');
        });
    }
};
