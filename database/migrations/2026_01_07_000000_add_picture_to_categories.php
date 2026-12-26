<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('picture', 30)->default('hill');
        });

        foreach (['Koordinaten' => 'coordinates', 'Karte' => 'map', 'Kompass' => 'compass', 'Im Gelände' => 'terrain'] as $name => $picture) {
            DB::table('categories')->where('name', $name)->update(['picture' => $picture]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('picture');
        });
    }
};
