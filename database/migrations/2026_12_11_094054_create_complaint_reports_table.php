<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_reports', function (Blueprint $table) {
            $table->id();
            $table->text('keluhan');
            $table->string('kategori_keluhan', 100);
            $table->unsignedBigInteger('unit_id')->nullable()->index(); // db_user.units.id
            $table->string('unit_name', 255)->nullable(); // snapshot nama unit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['unit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_reports');
    }
};
