<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('revision_version')->default(0);
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('first_published_at')->nullable();
            $table->uuid('redaction_key')->nullable();
            $table->foreignId('redacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('redacted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'first_published_at']);
            $table->index('redacted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};
