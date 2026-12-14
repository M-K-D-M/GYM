<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('portal_code_hash', 255)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->unique()->constrained()->cascadeOnDelete();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('member_id')->constrained('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropConstrainedForeignId('employee_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('member_id'));
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn('portal_code_hash'));
    }
};
