<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->string('title', 191);
            $table->string('slug', 191)->unique();
            $table->string('tagline', 191)->nullable();
            $table->longText('summary_markdown')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('session_count')->default(1);
            $table->string('timing', 191);
            $table->string('venue', 191);
            $table->decimal('duration_hours', 6, 2);
            $table->date('registration_deadline')->nullable();
            $table->unsignedInteger('seat_limit')->nullable();
            $table->text('banner_url')->nullable();
            $table->string('banner_path', 191)->nullable();
            $table->string('banner_original_name', 255)->nullable();
            $table->string('status', 32)->default('draft');
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainings');
    }
};
