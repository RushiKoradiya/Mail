<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['email_id', 'body_text', 'body_html'])]
class EmailBody extends Model
{
    protected $primaryKey = 'email_id';

    public $incrementing = false;

    public $timestamps = false;

    public function email(): BelongsTo
    {
        return $this->belongsTo(Email::class);
    }
}
