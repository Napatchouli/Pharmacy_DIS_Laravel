<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_case_question_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_case_id')->constrained()->cascadeOnDelete();
            $table->string('type', 80);
            $table->text('other_detail')->nullable();
            $table->timestamps();

            $table->unique(['consultation_case_id', 'type']);
            $table->index(['type', 'consultation_case_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_case_question_types');
    }
};
