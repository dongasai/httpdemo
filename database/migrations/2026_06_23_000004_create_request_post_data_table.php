<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_post_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('http_request_id')->constrained()->onDelete('cascade')->index();
            $table->string('key')->index();
            $table->longText('value');
            $table->boolean('is_json')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_post_data');
    }
};
