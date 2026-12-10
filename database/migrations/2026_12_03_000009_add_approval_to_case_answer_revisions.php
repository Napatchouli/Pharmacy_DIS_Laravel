<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('case_answer_revisions', 'approved_at')) {
            Schema::table('case_answer_revisions', function (Blueprint $table): void {
                $table->timestamp('approved_at')->nullable()->after('body_markdown');
                $table->index(['consultation_case_id', 'approved_at']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('case_answer_revisions', 'approved_at')) {
            Schema::table('case_answer_revisions', function (Blueprint $table): void {
                $table->dropIndex(['consultation_case_id', 'approved_at']);
                $table->dropColumn('approved_at');
            });
        }
    }
};
