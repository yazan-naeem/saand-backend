<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->enum('type', ['security_alert', 'announcement', 'update', 'urgent'])->default('announcement');
            $table->enum('target_role', ['all', 'admin', 'user', 'moderator'])->default('all');
            $table->string('sent_by')->default('إدارة المنصة');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // زرع إشعارات أمنية واقعية أولية
        DB::table('admin_notifications')->insert([
            [
                'title' => 'تنبيه أمني عاجل: موجة تصيد تستهدف عملاء البنوك',
                'message' => 'تم رصد حملة احتيالية جديدة تستخدم رسائل نصية منتحلة صفحة تحديث الهوية الوطنية. يرجى توعية المستخدمين بعدم مشاركة رموز OTP.',
                'type' => 'urgent',
                'target_role' => 'all',
                'sent_by' => 'مدير النظام (Admin)',
                'is_read' => false,
                'created_at' => now()->subHours(1),
                'updated_at' => now()->subHours(1),
            ],
            [
                'title' => 'تحديث المنظومة: ترقية جدار الحماية وميدلوير الصلاحيات',
                'message' => 'تم تطبيق بروتوكول حماية الجلسات المشفرة وتحديث فلاتر رصد محاولات الاختراق بنجاح.',
                'type' => 'security_alert',
                'target_role' => 'admin',
                'sent_by' => 'مسؤول الأمان السيبراني',
                'is_read' => false,
                'created_at' => now()->subHours(4),
                'updated_at' => now()->subHours(4),
            ],
            [
                'title' => 'تعميم: إضافة اختبار تفاعلي جديد حول مخاطر التزييف العميق',
                'message' => 'أصبح بإمكان كافة الطلاب والمستخدمين تقديم اختبار كشف التزييف العميق واستنساخ الأصوات من قسم الاختبارات.',
                'type' => 'announcement',
                'target_role' => 'user',
                'sent_by' => 'محرر المحتوى',
                'is_read' => true,
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ]
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
