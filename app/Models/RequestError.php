<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestError extends Model
{
    protected $fillable = [
        'http_request_id',
        'error_type',
        'error_message',
        'error_code',
        'stack_trace',
    ];

    public function httpRequest(): BelongsTo
    {
        return $this->belongsTo(HttpRequest::class);
    }
}
