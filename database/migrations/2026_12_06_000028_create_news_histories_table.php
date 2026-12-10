<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_histories', function (Blueprint $table): void {
            $table->id();
            // Keep the audit row independent from future news deletion/retention.
            $table->unsignedBigInteger('news_id');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username');
            $table->string('action', 40);
            $table->string('title', 200)->nullable();
            $table->timestamp('occurred_at')->useCurrent();

            $table->index(['news_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_histories');
    }
};
