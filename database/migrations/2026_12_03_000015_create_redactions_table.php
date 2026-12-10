<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redactions', function (Blueprint $table): void {
            $table->id();
            $table->string('target_type', 180);
            $table->unsignedBigInteger('target_id');
            $table->uuid('target_key');
            $table->string('field', 80);
            $table->foreignId('redacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('redacted_at')->useCurrent();

            $table->unique(['target_type', 'target_id', 'field']);
            $table->index(['target_type', 'target_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redactions');
    }
};
