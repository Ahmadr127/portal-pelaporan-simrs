<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaint_reports', function (Blueprint $table) {
            $table->text('keluhan')->nullable()->change();
            $table->string('kategori_keluhan', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('complaint_reports', function (Blueprint $table) {
            $table->text('keluhan')->nullable(false)->change();
            $table->string('kategori_keluhan', 100)->nullable(false)->change();
        });
    }
};
