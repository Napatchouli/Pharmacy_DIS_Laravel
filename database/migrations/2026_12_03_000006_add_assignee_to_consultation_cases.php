<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('consultation_cases', 'assignee_id')) {
            Schema::table('consultation_cases', function (Blueprint $table): void {
                $table->foreignId('assignee_id')->nullable()->after('requester_id')->constrained('users')->nullOnDelete();
                $table->index(['assignee_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('consultation_cases', 'assignee_id')) {
            Schema::table('consultation_cases', function (Blueprint $table): void {
                $table->dropForeign(['assignee_id']);
                $table->dropIndex(['assignee_id', 'status']);
                $table->dropColumn('assignee_id');
            });
        }
    }
};
