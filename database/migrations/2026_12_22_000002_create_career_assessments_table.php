<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->index();
            $table->char('resume_sha256', 64);
            $table->string('provider', 32);
            $table->string('model', 191);
            $table->json('result')->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'resume_sha256', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_assessments');
    }
};
