<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_question_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_revision_id')->constrained('article_revisions')->cascadeOnDelete();
            $table->string('type', 80);
            $table->text('other_detail')->nullable();
            $table->timestamps();

            $table->unique(['article_revision_id', 'type']);
            $table->index(['type', 'article_revision_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_question_types');
    }
};
