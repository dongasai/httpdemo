<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('http_request_id')->constrained()->onDelete('cascade');
            $table->integer('status_code')->index();
            $table->json('headers')->nullable();
            $table->longText('body')->nullable();
            $table->boolean('is_json')->default(false)->index();
            $table->json('json_data')->nullable();
            $table->integer('response_time_ms')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_responses');
    }
};
