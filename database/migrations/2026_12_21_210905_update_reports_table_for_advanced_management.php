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
            $table->string('reporter_name')->nullable()->after('user_id');
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium')->after('type');
            $table->text('reported_url')->nullable()->after('subject');
            $table->text('admin_notes')->nullable()->after('details');
            $table->string('status', 30)->default('pending')->change();
        });

        // زرع بلاغات سيبرانية واقعية لتظهر في اللوحة مباشرة
        DB::table('reports')->insert([
            [
                'reporter_name' => 'محمد السعيد',
                'type' => 'رابط تصيد احتيالي',
                'severity' => 'critical',
                'subject' => 'انتحال صفحة تسجيل دخول بنكي وطلب رمز OTP',
                'reported_url' => 'https://al-rajhi-secure-login.top/auth',
                'details' => 'وصلتني رسالة SMS تدعي إيقاف بطاقتي، وعند فتح الرابط تبين أنه موقع مستنسخ من البنك بدقة لسرقة بطاقات الائتمان.',
                'admin_notes' => 'تم فحص الرابط وإدراجه ضمن قائمة الحظر وجارِ التبليغ لمزود النطاق لحجبه.',
                'status' => 'in_progress',
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(1),
            ],
            [
                'reporter_name' => 'فاعل خير (مجهول)',
                'type' => 'احتيال مالي',
                'severity' => 'high',
                'subject' => 'متجر وهمي يروج لمنتجات بأسعار غير منطقية لسرقة البطاقات',
                'reported_url' => 'https://super-mega-discounts-store.xyz',
                'details' => 'إعلانات ممولة على إنستغرام لبيع هواتف بنصف السعر، عند محاولة الشراء يسحب الموقع مبالغ دون إرسال فاتورة.',
                'admin_notes' => 'تم التحقق من المتجر وتبين أنه مسجل منذ 3 أيام فقط ولا يملك سجلاً تجارياً.',
                'status' => 'pending',
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subHours(5),
            ],
            [
                'reporter_name' => 'خالد النجار',
                'type' => 'ابتزاز إلكتروني',
                'severity' => 'critical',
                'subject' => 'حساب منتحل يهدد بنشر صور ومحادثات مفبركة',
                'reported_url' => 'https://t.me/threat_account_scam',
                'details' => 'شخص على تيليجرام يبتز أحد أفراد الأسرة بمحادثات تم تعديلها بالذكاء الاصطناعي ويطلب تحويل عبر العملات الرقمية.',
                'admin_notes' => 'تم توجيه المستخدم لحفظ الأدلة وإبلاغ وحدة مكافحة الجرائم المعلوماتية فوراً مع حظر الحساب.',
                'status' => 'resolved',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subHours(3),
            ]
        ]);
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['reporter_name', 'severity', 'reported_url', 'admin_notes']);
        });
    }
};
