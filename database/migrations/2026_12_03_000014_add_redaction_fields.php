<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private array $tables = [
        'consultation_cases',
        'case_messages',
        'case_answer_revisions',
        'articles',
        'article_revisions',
        'attachments',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('redaction_key')->nullable()->unique();
                $table->foreignId('redacted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('redacted_at')->nullable();
            });
        }

        foreach ($this->tables as $tableName) {
            DB::table($tableName)
                ->whereNull('redaction_key')
                ->orderBy('id')
                ->chunkById(100, function ($rows) use ($tableName): void {
                    foreach ($rows as $row) {
                        DB::table($tableName)
                            ->where('id', $row->id)
                            ->update(['redaction_key' => (string) Str::uuid()]);
                    }
                });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropForeign(['redacted_by']);
                $table->dropUnique($tableName.'_redaction_key_unique');
                $table->dropColumn(['redaction_key', 'redacted_by', 'redacted_at']);
            });
        }
    }
};
