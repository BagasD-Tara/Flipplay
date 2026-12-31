<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('media_type'); // Streaming Video | Digital Reading
            $table->string('category');   // Anime, Drama, Manga, Light Novel, dll.
            $table->string('genre');
            $table->unsignedSmallInteger('release_year');
            $table->decimal('rating', 3, 1)->default(0.0);
            $table->text('synopsis');
            $table->boolean('available')->default(true);

            // Atribut khusus Streaming Video
            $table->unsignedInteger('total_episodes')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('studio')->nullable();

            // Atribut khusus Digital Reading
            $table->string('author')->nullable();
            $table->unsignedInteger('total_chapters')->nullable();
            $table->string('publisher')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};

