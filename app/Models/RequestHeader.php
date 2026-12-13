<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestHeader extends Model
{
    protected $fillable = [
        'http_request_id',
        'key',
        'value',
    ];

    public function httpRequest(): BelongsTo
    {
        return $this->belongsTo(HttpRequest::class);
    }
}
