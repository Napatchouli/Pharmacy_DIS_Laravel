<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keyword_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('normalized_name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('keyword_taggables', function (Blueprint $table): void {
            $table->foreignId('keyword_tag_id')->constrained('keyword_tags')->cascadeOnDelete();
            $table->string('taggable_type', 180);
            $table->unsignedBigInteger('taggable_id');
            $table->timestamps();

            $table->unique(['keyword_tag_id', 'taggable_type', 'taggable_id']);
            $table->index(['taggable_type', 'taggable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keyword_taggables');
        Schema::dropIfExists('keyword_tags');
    }
};
