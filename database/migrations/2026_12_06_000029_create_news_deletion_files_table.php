<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_deletion_files', function (Blueprint $table): void {
            // Keep only retryable file metadata after the attachment rows are removed.
            $table->id();
            $table->unsignedBigInteger('news_id');
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->unique(['news_id', 'disk', 'path']);
            $table->index(['news_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_deletion_files');
    }
};
