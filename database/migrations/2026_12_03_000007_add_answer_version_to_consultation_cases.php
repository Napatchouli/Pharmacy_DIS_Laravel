<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('consultation_cases', 'answer_version')) {
            Schema::table('consultation_cases', function (Blueprint $table): void {
                $table->unsignedInteger('answer_version')->default(0)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('consultation_cases', 'answer_version')) {
            Schema::table('consultation_cases', function (Blueprint $table): void {
                $table->dropColumn('answer_version');
            });
        }
    }
};
