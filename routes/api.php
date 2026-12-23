<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\PublicDataController;

// 1. رابط الزرع السريع للاختبارات
Route::get('/seed-quiz', function () {
    $quiz = \App\Models\Quiz::updateOrCreate(
        ['id' => 1],
        [
            'title' => 'اختبار كشف التصيد الإلكتروني',
            'description' => 'هل تستطيع التفريق بين الروابط الآمنة وحيل المتصيدين؟ أجب عن الأسئلة لاختبار جاهزيتك.',
            'difficulty' => 'متوسط',
            'time_estimate' => '4 دقائق',
            'status' => 'published',
        ]
    );

    $quiz->questions()->delete();

    $quiz->questions()->createMany([
        [
            'question_text' => 'وصلك بريد إلكتروني يدعي أنه من البنك يطلب تحديث بياناتك عبر رابط خلال 24 ساعة، ما الإجراء الصحيح؟',
            'options' => [
                'الضغط على الرابط وتحديث البيانات فوراً لحماية الحساب',
                'تجاهل الرسالة وحذفها، أو التواصل مع رقم البنك الرسمي للتحقق',
                'إعادة إرسال الرسالة لأصدقائك لتحذيرهم',
                'الرد على البريد وطلب مزيد من الإيضاحات'
            ],
            'correct_answer' => 1,
            'explanation' => 'البنوك والجهات المالية لا تطلب مطلقاً تحديث البيانات الحساسة أو كلمات المرور عبر روابط في البريد الإلكتروني.'
        ],
        [
            'question_text' => 'أي من الروابط التالية يُعد أكثر اشتباهاً بكونه رابطاً مزيفاً؟',
            'options' => [
                'https://accounts.google.com/login',
                'https://www.bank-secure-support.top/verify-login',
                'https://store.steampowered.com',
                'https://portal.saand-security.org'
            ],
            'correct_answer' => 1,
            'explanation' => 'استخدام نطاقات مثل .top مع أسماء مركبة مريبة يُعد من أشهر أساليب صفحات التصيد المؤقتة.'
        ],
        [
            'question_text' => 'ما هي ميزة المصادقة الثنائية (2FA) الأفضل والأكثر أماناً؟',
            'options' => [
                'الرسائل النصية القصيرة (SMS)',
                'تطبيقات التوثيق (Authenticator Apps) ومفاتيح الأمان الفيزيائية',
                'إرسال رمز التوثيق إلى بريد إلكتروني بديل غير محمي',
                'الاعتماد على سؤال الأمان السري فقط'
            ],
            'correct_answer' => 1,
            'explanation' => 'تطبيقات التوثيق ومفاتيح الأمان لا يمكن اعتراضها بسهولة عبر هجمات تبديل الشريحة (SIM Swap) عكس رسائل الـ SMS.'
        ]
    ]);

    return response()->json([
        'status' => 'success',
        'message' => 'تم إنشاء الاختبار وأسئلته بنجاح داخل قاعدة البيانات!',
        'data' => $quiz->load('questions')
    ]);
});

// 2. مسارات المنظومة الرئيسية (الإصدار v1)
Route::prefix('v1')->group(function () {

    // المسارات العامة (متاحة دون توكن)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // مسارات استعادة كلمة المرور عبر الجوال (جديد)
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/{slug}', [ArticleController::class, 'show']);

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/quizzes', [QuizController::class, 'index']);
    Route::get('/quizzes/{id}', [QuizController::class, 'show']);

    Route::get('/tips/active', [PublicDataController::class, 'activeTip']);
    Route::get('/sources', [PublicDataController::class, 'sources']);

    // المسارات المحمية بتوكن Sanctum للمستخدمين المسجلين
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::post('/articles/{id}/bookmark', [ArticleController::class, 'toggleBookmark']);
        Route::post('/quizzes/{id}/submit', [QuizController::class, 'submit']);
        Route::get('/user/quiz-results', [QuizController::class, 'userResults']);

        // مسارات الإدارة المحمية بالتوكن ورتب الإدارة
        Route::prefix('admin')->group(function () {
            Route::get('/stats', [AdminController::class, 'stats']);

            // إدارة المستخدمين والصلاحيات
            Route::get('/users', [AdminController::class, 'users']);
            Route::get('/users/{id}', [AdminController::class, 'showUser']);
            Route::put('/users/{id}', [AdminController::class, 'updateUser']);
            Route::put('/users/{id}/role', [AdminController::class, 'updateUserRole']);
            Route::put('/users/{id}/status', [AdminController::class, 'toggleUserStatus']);
            Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

            // إدارة المقالات
            Route::post('/articles', [AdminController::class, 'storeArticle']);
            Route::delete('/articles/{id}', [AdminController::class, 'deleteArticle']);

            // إدارة الاختبارات والأسئلة والتحليلات
            Route::get('/quizzes', [AdminController::class, 'adminQuizzes']);
            Route::post('/quizzes', [AdminController::class, 'storeQuiz']);
            Route::put('/quizzes/{id}', [AdminController::class, 'updateQuiz']);
            Route::delete('/quizzes/{id}', [AdminController::class, 'deleteQuiz']);

            Route::get('/quizzes/{id}/questions', [AdminController::class, 'quizQuestions']);
            Route::post('/quizzes/{id}/questions', [AdminController::class, 'storeQuestion']);
            Route::delete('/questions/{id}', [AdminController::class, 'deleteQuestion']);

            Route::get('/quizzes-analytics', [AdminController::class, 'quizAnalytics']);

            // مركز الأمن والحماية السيبراني
            Route::get('/security/overview', [AdminController::class, 'securityOverview']);
            Route::get('/security/logins', [AdminController::class, 'loginLogs']);
            Route::get('/security/audit-logs', [AdminController::class, 'auditLogs']);
            Route::get('/security/sessions', [AdminController::class, 'activeSessions']);
            Route::delete('/security/sessions/{id}', [AdminController::class, 'revokeSession']);
            Route::get('/security/blocked-ips', [AdminController::class, 'blockedIps']);
            Route::post('/security/blocked-ips', [AdminController::class, 'storeBlockedIp']);
            Route::delete('/security/blocked-ips/{id}', [AdminController::class, 'deleteBlockedIp']);

            // إدارة البلاغات ومكافحة الاحتيال
            Route::get('/reports', [AdminController::class, 'reports']);
            Route::get('/reports/{id}', [AdminController::class, 'showReport']);
            Route::put('/reports/{id}', [AdminController::class, 'updateReport']);
            Route::delete('/reports/{id}', [AdminController::class, 'deleteReport']);

            // التحليلات المتقدمة
            Route::get('/analytics/advanced', [AdminController::class, 'advancedAnalytics']);

            // إدارة الإشعارات والتعاميم
            Route::get('/notifications', [AdminController::class, 'notifications']);
            Route::post('/notifications', [AdminController::class, 'storeNotification']);
            Route::delete('/notifications/{id}', [AdminController::class, 'deleteNotification']);
            Route::post('/notifications/mark-read', [AdminController::class, 'markAllNotificationsRead']);
        });
    });
});
