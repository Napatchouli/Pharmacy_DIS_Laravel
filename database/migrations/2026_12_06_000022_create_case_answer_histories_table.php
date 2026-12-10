<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_answer_histories', function (Blueprint $table): void {
            // Keep audit rows independent from future case/revision retention jobs.
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
            $table->unsignedBigInteger('answer_revision_id');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username');
            $table->string('action', 40);
            $table->string('subject', 160)->nullable();
            $table->timestamp('occurred_at')->useCurrent();

            $table->index(['consultation_case_id', 'occurred_at']);
            $table->index(['answer_revision_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_answer_histories');
    }
};
