
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('reporter_name')->nullable();
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->text('reported_url')->nullable();
            $table->text('admin_notes')->nullable();
        });

        // إزالة القيد القديم الذي يمنع الحالات الجديدة
        DB::statement('ALTER TABLE reports DROP CONSTRAINT IF EXISTS reports_status_check');

        // السماح بحالات البلاغات الجديدة والقديمة
        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT reports_status_check
            CHECK (status IN (
                'pending',
                'reviewed',
                'in_progress',
                'resolved',
                'dismissed'
            ))
        ");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reports DROP CONSTRAINT IF EXISTS reports_status_check');

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT reports_status_check
            CHECK (status IN ('pending', 'reviewed', 'dismissed'))
        ");

        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn([
                'reporter_name',
                'severity',
                'reported_url',
                'admin_notes'
            ]);
        });
    }
};
