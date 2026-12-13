<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HttpRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'method',
        'url',
        'target_url',
        'status_code',
        'is_success',
        'timeout_seconds',
    ];

    protected $casts = [
        'is_success' => 'boolean',
        'timeout_seconds' => 'integer',
        'status_code' => 'integer',
    ];

    public function headers(): HasMany
    {
        return $this->hasMany(RequestHeader::class);
    }

    public function queryParams(): HasMany
    {
        return $this->hasMany(RequestQueryParam::class);
    }

    public function postData(): HasMany
    {
        return $this->hasMany(RequestPostData::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(RequestFile::class);
    }

    public function response(): HasOne
    {
        return $this->hasOne(RequestResponse::class);
    }

    public function error(): HasOne
    {
        return $this->hasOne(RequestError::class);
    }

    public function getFullRequestAttribute(): array
    {
        return [
            'headers' => $this->headers->pluck('value', 'key')->toArray(),
            'query_params' => $this->queryParams->pluck('value', 'key')->toArray(),
            'post_data' => $this->postData->pluck('value', 'key')->toArray(),
            'files' => $this->files->map(function ($file) {
                return [
                    'field_name' => $file->field_name,
                    'original_name' => $file->original_name,
                    'mime_type' => $file->mime_type,
                    'file_size' => $file->file_size,
                    'file_hash' => $file->file_hash,
                ];
            })->toArray(),
        ];
    }
}
