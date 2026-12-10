<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_revision_id')->constrained('article_revisions')->cascadeOnDelete();
            $table->text('citation');
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['article_revision_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_references');
    }
};
