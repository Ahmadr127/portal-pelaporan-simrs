<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Timeline mandiri tidak lagi memiliki field target Go Live.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('timelines', 'target_go_live')) {
            return;
        }

        Schema::table('timelines', function (Blueprint $table) {
            $table->dropIndex(['target_go_live']);
            $table->dropColumn('target_go_live');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('timelines', 'target_go_live')) {
            return;
        }

        Schema::table('timelines', function (Blueprint $table) {
            $table->date('target_go_live')->nullable()->index();
        });
    }
};
