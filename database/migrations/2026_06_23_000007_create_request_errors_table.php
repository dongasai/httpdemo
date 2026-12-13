<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('http_request_id')->constrained()->onDelete('cascade');
            $table->string('error_type', 100)->index();
            $table->text('error_message');
            $table->string('error_code', 50)->index();
            $table->longText('stack_trace')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_errors');
    }
};
