<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('member_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            $table->string('title', 160);
            $table->text('body');
            $table->string('url', 255)->default('/cliente');
            $table->string('dedupe_key', 191);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('push_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['member_id', 'dedupe_key']);
            $table->index(['member_id', 'read_at', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('member_notifications'); }
};
