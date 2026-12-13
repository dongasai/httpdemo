<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestResponse extends Model
{
    protected $fillable = [
        'http_request_id',
        'status_code',
        'headers',
        'body',
        'is_json',
        'json_data',
        'response_time_ms',
    ];

    protected $casts = [
        'headers' => 'array',
        'is_json' => 'boolean',
        'json_data' => 'array',
        'status_code' => 'integer',
        'response_time_ms' => 'integer',
    ];

    public function httpRequest(): BelongsTo
    {
        return $this->belongsTo(HttpRequest::class);
    }
}
