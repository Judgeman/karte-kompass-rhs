<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('layout', 20);
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->text('aside')->nullable();
            $table->timestamps();
        });

        // Kopierte Folien teilen sich die Bilddatei, deshalb steht hier nur ihr Name
        Schema::create('slide_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slide_id')->constrained()->cascadeOnDelete();
            $table->string('file')->index();
            $table->string('alt')->nullable();
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slide_images');
        Schema::dropIfExists('slides');
        Schema::dropIfExists('decks');
    }
};
