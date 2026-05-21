<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('road_reports', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->double('latitude',  10, 6)->nullable();
            $table->double('longitude', 10, 6)->nullable();
            $table->string('damage_type', 100);
            $table->double('confidence',  5, 4);
            $table->integer('bbox_xmin');
            $table->integer('bbox_ymin');
            $table->integer('bbox_xmax');
            $table->integer('bbox_ymax');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('road_reports');
    }
};
