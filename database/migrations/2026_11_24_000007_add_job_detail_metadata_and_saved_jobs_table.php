<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table): void {
            $table->string('seniority_level', 64)->nullable()->default(null);
            $table->string('experience_required', 191)->nullable()->default(null);
            $table->string('salary_period', 16)->nullable()->default(null);
            $table->unsignedBigInteger('view_count')->default(0);
        });

        Schema::create('saved_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('job_listings')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'job_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_jobs');

        Schema::table('job_listings', function (Blueprint $table): void {
            $table->dropColumn(['seniority_level', 'experience_required', 'salary_period', 'view_count']);
        });
    }
};
