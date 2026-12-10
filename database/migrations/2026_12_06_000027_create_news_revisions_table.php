<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('title', 200);
            $table->longText('body_markdown');
            $table->foreignId('cover_attachment_id')->nullable()->constrained('attachments')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('redacted_at')->nullable();
            $table->timestamps();

            $table->unique(['news_id', 'version']);
            $table->index(['news_id', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_revisions');
    }
};
