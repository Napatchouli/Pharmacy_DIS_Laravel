<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_deletion_files', function (Blueprint $table): void {
            // This evidence remains after the attachment row is removed so a
            // failed storage delete can be retried without retaining content.
            $table->id();
            $table->unsignedBigInteger('consultation_case_id');
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->unique(['consultation_case_id', 'disk', 'path']);
            $table->index(['consultation_case_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_deletion_files');
    }
};
