<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->string('phone', 40)->nullable();
            $table->string('organization', 191)->nullable();
            $table->longText('notes')->nullable();
            $table->string('status', 32)->default('registered');
            $table->timestamp('registered_at')->useCurrent()->nullable();
            $table->timestamps();
            $table->unique(['training_id', 'email']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_registrations');
    }
};
