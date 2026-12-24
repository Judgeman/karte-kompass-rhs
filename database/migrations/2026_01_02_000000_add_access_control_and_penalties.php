<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Leer bedeutet: steht noch auf der Freigabeliste
            $table->timestamp('approved_at')->nullable();
        });
        DB::table('users')->update(['approved_at' => now()]);

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedInteger('penalty')->default(0);
        });
        // Bestehende Aufgaben: ein Viertel der Punkte je Fehlversuch, aufgerundet
        DB::table('tasks')->update(['penalty' => DB::raw('(points + 3 - (points + 3) % 4) / 4')]);
    }

    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn('penalty'));
        Schema::dropIfExists('invitations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('approved_at'));
    }
};
