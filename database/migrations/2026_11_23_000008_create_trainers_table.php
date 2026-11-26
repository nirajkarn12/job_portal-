C:\wamp64\bin\php\php8.3.14\php.exe artisan migrate
C:\wamp64\bin\php\php8.3.14\php.exe artisan db:seed --class=TrainingSeeder<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('slug', 191)->unique();
            $table->string('role', 100)->default('Trainer');
            $table->string('email', 191)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('photo_url')->nullable();
            $table->string('photo_path', 191)->nullable();
            $table->string('photo_original_name', 255)->nullable();
            $table->longText('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainers');
    }
};
