<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_intake_submissions', function (Blueprint $table) {
            $table->uuid('request_id')->primary();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('payload_hash', 64);
            $table->json('response_json');
            $table->timestamps();

            $table->index(['campaign_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_intake_submissions');
    }
};
