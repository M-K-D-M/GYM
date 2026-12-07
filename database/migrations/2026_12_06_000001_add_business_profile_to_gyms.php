<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->string('logo_path')->nullable();
            $table->string('brand_primary', 7)->default('#b6f36a');
            $table->string('brand_accent', 7)->default('#f3d17f');
            $table->json('services')->nullable();
            $table->json('opening_hours')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'brand_primary', 'brand_accent', 'services', 'opening_hours']);
        });
    }
};
