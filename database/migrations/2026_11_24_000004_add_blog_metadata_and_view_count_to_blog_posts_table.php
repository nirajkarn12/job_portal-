<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('category_name', 191)->default('HR Insider');
            $table->text('category_url')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
        });

        DB::table('blog_posts')->whereNull('category_url')->update([
            'category_url' => 'https://merojob.com/blog/category/hr-insider',
        ]);
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn(['category_name', 'category_url', 'view_count']);
        });
    }
};
