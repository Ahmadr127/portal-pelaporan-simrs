<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'organization_unit_id')) {
            Schema::table('users', function (Blueprint $table) {
                try {
                    $table->dropConstrainedForeignId('organization_unit_id');
                } catch (\Throwable $e) {
                    try {
                        $table->dropColumn('organization_unit_id');
                    } catch (\Throwable $e) {
                        // Kolom/FK mungkin sudah tidak ada.
                    }
                }
            });
        }

        Schema::dropIfExists('organization_units');
        Schema::dropIfExists('organization_types');
    }

    public function down(): void
    {
        // Tidak dipulihkan: organisasi lokal diganti db_user.units (sumber kebenaran).
    }
};
