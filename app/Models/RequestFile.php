<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestFile extends Model
{
    protected $fillable = [
        'http_request_id',
        'field_name',
        'original_name',
        'stored_name',
        'mime_type',
        'file_size',
        'file_path',
        'file_hash',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function httpRequest(): BelongsTo
    {
        return $this->belongsTo(HttpRequest::class);
    }
}
