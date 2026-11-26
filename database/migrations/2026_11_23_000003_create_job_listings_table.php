<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('job_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 191);
            $table->string('slug', 191)->unique();
            $table->string('employment_type', 32)->default('full_time');
            $table->string('workplace_type', 32)->default('onsite');
            $table->string('location', 191);
            $table->longText('description');
            $table->longText('requirements')->nullable();
            $table->longText('responsibilities')->nullable();
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->char('salary_currency', 3)->default('NPR');
            $table->unsignedInteger('openings')->default(1);
            $table->string('status', 32)->default('draft');
            $table->date('application_deadline')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'application_deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_listings');
    }
};
