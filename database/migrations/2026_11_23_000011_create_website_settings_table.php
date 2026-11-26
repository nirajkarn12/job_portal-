<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 191)->default('Nepal Job Portal');
            $table->string('tagline', 255)->nullable();
            $table->text('logo_url')->nullable();
            $table->string('logo_path', 191)->nullable();
            $table->string('logo_original_name', 255)->nullable();
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->text('meta_keywords')->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('footer_text', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_settings');
    }
};
