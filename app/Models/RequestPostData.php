<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestPostData extends Model
{
    protected $fillable = [
        'http_request_id',
        'key',
        'value',
        'is_json',
    ];

    protected $casts = [
        'is_json' => 'boolean',
    ];

    public function httpRequest(): BelongsTo
    {
        return $this->belongsTo(HttpRequest::class);
    }
}
