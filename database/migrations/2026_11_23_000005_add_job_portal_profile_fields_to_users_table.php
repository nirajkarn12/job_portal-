<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_type', 32)->default('candidate');
            $table->string('phone', 40)->nullable();
            $table->string('headline', 191)->nullable();
            $table->string('location', 191)->nullable();
            $table->text('bio')->nullable();
            $table->string('resume_url', 191)->nullable();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn([
                'account_type',
                'phone',
                'headline',
                'location',
                'bio',
                'resume_url',
            ]);
        });
    }
};
