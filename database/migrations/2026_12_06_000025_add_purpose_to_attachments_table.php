<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            $table->string('purpose', 30)->default('attachment');
            $table->index(['attachable_type', 'attachable_id', 'purpose', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            $table->dropIndex('attachments_attachable_type_attachable_id_purpose_revoked_at_index');
            $table->dropColumn('purpose');
        });
    }
};
