<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->string('brand_background', 7)->default('#101411');
            $table->string('brand_background_secondary', 7)->default('#293a27');
            $table->string('background_mode')->default('solid');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->text('injuries')->nullable();
            $table->date('started_at')->nullable();
        });

        DB::table('members')->whereNull('started_at')->update([
            'started_at' => DB::raw('DATE(created_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['injuries', 'started_at']);
        });

        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn(['brand_background', 'brand_background_secondary', 'background_mode']);
        });
    }
};
