<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('consultation_case_id')->constrained('consultation_cases')->cascadeOnDelete();
            $table->string('event', 32);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'read_at']);
            $table->index(['consultation_case_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_notifications');
    }
};
