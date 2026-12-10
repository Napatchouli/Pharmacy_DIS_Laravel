<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_answer_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->text('body_markdown');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['consultation_case_id', 'version']);
            $table->index(['consultation_case_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_answer_revisions');
    }
};
