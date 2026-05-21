<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('road_reports', function (Blueprint $table) {
            // Nullable so existing rows are not affected
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            // Default 'menunggu' so existing rows get a sensible status
            $table->string('status', 20)->default('menunggu')->after('bbox_ymax');
        });
    }

    public function down(): void
    {
        Schema::table('road_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('status');
        });
    }
};
