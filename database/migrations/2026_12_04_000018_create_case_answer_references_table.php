<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_answer_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('case_answer_revision_id')->constrained('case_answer_revisions')->cascadeOnDelete();
            $table->text('citation');
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['case_answer_revision_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_answer_references');
    }
};
