<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->string('category', 60);
            $table->string('risk_level', 20); // LOW, MEDIUM, HIGH
            $table->string('action_taken', 30); // blocked, flagged
            $table->json('matched_rules')->nullable();
            $table->string('snippet', 120)->nullable();
            $table->timestamps();

            $table->index(['risk_level', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_moderation_logs');
    }
};
