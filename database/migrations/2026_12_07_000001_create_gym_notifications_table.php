<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gym_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title', 160);
            $table->text('body');
            $table->string('url', 500)->nullable();
            $table->string('dedupe_key', 191);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['gym_id', 'dedupe_key']);
            $table->index(['gym_id', 'read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_notifications');
    }
};
