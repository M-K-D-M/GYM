<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->unsignedSmallInteger('points_per_visit')->default(1);
            $table->unsignedSmallInteger('reward_points_threshold')->default(10);
            $table->string('reward_description', 160)->default('Beneficio especial del gimnasio');
        });
    }

    public function down(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn(['points_per_visit', 'reward_points_threshold', 'reward_description']);
        });
    }
};
