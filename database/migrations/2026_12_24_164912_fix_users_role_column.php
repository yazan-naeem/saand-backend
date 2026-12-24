<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // تحويل عمود الرتبة إلى VARCHAR ليقبل كافة الرتب الخمسة بسلاسة في PostgreSQL
        try {
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(50) USING role::varchar');
        } catch (\Throwable $e) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 50)->default('user')->change();
            });
        }
    }

    public function down(): void
    {
        //
    }
};
