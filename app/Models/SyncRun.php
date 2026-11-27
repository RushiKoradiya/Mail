<?php

namespace App\Models;

use App\Enums\SyncRange;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['range', 'stored_count', 'failed_count', 'analysed_count', 'has_more', 'error_code', 'started_at', 'finished_at'])]
class SyncRun extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'range' => SyncRange::class,
            'has_more' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
