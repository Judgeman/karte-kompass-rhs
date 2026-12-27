<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leaderboards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('token', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('shows_overall')->default(false);
            $table->timestamps();
        });

        Schema::create('leaderboard_user', function (Blueprint $table) {
            $table->foreignId('leaderboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['leaderboard_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_user');
        Schema::dropIfExists('leaderboards');
    }
};
