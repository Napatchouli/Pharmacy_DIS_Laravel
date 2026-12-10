<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['target_type', 'target_id', 'target_key', 'field', 'redacted_by', 'redacted_at'])]
class Redaction extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['redacted_at' => 'datetime'];
    }

    public function redactor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redacted_by');
    }
}
