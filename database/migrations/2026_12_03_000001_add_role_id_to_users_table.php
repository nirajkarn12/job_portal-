<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('role_id')->default(10)->index()->after('is_admin');
        });

        DB::table('users')->where('is_admin', true)->update(['role_id' => 100]);
        DB::table('users')->where('is_admin', false)->where('account_type', 'employer')->update(['role_id' => 30]);
        DB::table('users')->where('is_admin', false)->where('account_type', 'trainer')->update(['role_id' => 20]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role_id');
        });
    }
};
