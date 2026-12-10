<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['consultation_case_id', 'created_at']);
        });

        Schema::create('case_assignment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['consultation_case_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_assignment_events');
        Schema::dropIfExists('case_messages');
    }
};