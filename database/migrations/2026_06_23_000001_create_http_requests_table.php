<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('http_requests', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10)->index();
            $table->text('url');
            $table->text('target_url');
            $table->integer('status_code')->nullable()->index();
            $table->boolean('is_success')->default(false)->index();
            $table->integer('timeout_seconds')->default(30);
            $table->timestamps();

            $table->index(['method', 'status_code'], 'idx_method_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('http_requests');
    }
};
