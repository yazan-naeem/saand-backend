<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\PublicDataController;

// 1. رابط الزرع السحابي المجاني بنقرة واحدة
Route::get('/run-seed', function () {
    try {
        Artisan::call('db:seed', ['--force' => true]);
        return response()->json([
            'status' => 'success',
            'message' => 'تم زرع كافة المقالات والتصنيفات والاختبارات وحسابات الإدارة بنجاح في قاعدة بيانات Render السحابية!',
            'output' => Artisan::output()
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'حدث خطأ أثناء الزرع: ' . $e->getMessage()
        ], 500);
    }
});

// 2. مسارات المنظومة الرئيسية (الإصدار v1)
Route::prefix('v1')->group(function () {
    
    // المسارات العامة
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/{slug}', [ArticleController::class, 'show']);

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/quizzes', [QuizController::class, 'index']);
    Route::get('/quizzes/{id}', [QuizController::class, 'show']);

    Route::get('/tips/active', [PublicDataController::class, 'activeTip']);
    Route::get('/sources', [PublicDataController::class, 'sources']);

    // المسارات المحمية بتوكن Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::post('/articles/{id}/bookmark', [ArticleController::class, 'toggleBookmark']);
        Route::post('/quizzes/{id}/submit', [QuizController::class, 'submit']);
        Route::get('/user/quiz-results', [QuizController::class, 'userResults']);

        // مسارات الإدارة (تدعم POST و PUT و DELETE لضمان عبورها عبر أي جدار حماية)
        Route::prefix('admin')->group(function () {
            Route::get('/stats', [AdminController::class, 'stats']);
            
            // إدارة المستخدمين والصلاحيات
            Route::get('/users', [AdminController::class, 'users']);
            Route::get('/users/{id}', [AdminController::class, 'showUser']);
            Route::match(['put', 'post'], '/users/{id}', [AdminController::class, 'updateUser']);
            Route::match(['put', 'post'], '/users/{id}/role', [AdminController::class, 'updateUserRole']);
            Route::match(['put', 'post'], '/users/{id}/status', [AdminController::class, 'toggleUserStatus']);
            Route::match(['delete', 'post'], '/users/{id}/delete', [AdminController::class, 'deleteUser']);
            Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

            // إدارة المقالات
            Route::post('/articles', [AdminController::class, 'storeArticle']);
            Route::match(['delete', 'post'], '/articles/{id}/delete', [AdminController::class, 'deleteArticle']);
            Route::delete('/articles/{id}', [AdminController::class, 'deleteArticle']);

            // إدارة الاختبارات والأسئلة والتحليلات
            Route::get('/quizzes', [AdminController::class, 'adminQuizzes']);
            Route::post('/quizzes', [AdminController::class, 'storeQuiz']);
            Route::match(['put', 'post'], '/quizzes/{id}', [AdminController::class, 'updateQuiz']);
            Route::match(['delete', 'post'], '/quizzes/{id}/delete', [AdminController::class, 'deleteQuiz']);
            Route::delete('/quizzes/{id}', [AdminController::class, 'deleteQuiz']);

            Route::get('/quizzes/{id}/questions', [AdminController::class, 'quizQuestions']);
            Route::post('/quizzes/{id}/questions', [AdminController::class, 'storeQuestion']);
            Route::match(['delete', 'post'], '/questions/{id}/delete', [AdminController::class, 'deleteQuestion']);
            Route::delete('/questions/{id}', [AdminController::class, 'deleteQuestion']);

            Route::get('/quizzes-analytics', [AdminController::class, 'quizAnalytics']);

            // مركز الأمن والحماية السيبراني
            Route::get('/security/overview', [AdminController::class, 'securityOverview']);
            Route::get('/security/logins', [AdminController::class, 'loginLogs']);
            Route::get('/security/audit-logs', [AdminController::class, 'auditLogs']);
            Route::get('/security/sessions', [AdminController::class, 'activeSessions']);
            Route::match(['delete', 'post'], '/security/sessions/{id}/revoke', [AdminController::class, 'revokeSession']);
            Route::delete('/security/sessions/{id}', [AdminController::class, 'revokeSession']);
            Route::get('/security/blocked-ips', [AdminController::class, 'blockedIps']);
            Route::post('/security/blocked-ips', [AdminController::class, 'storeBlockedIp']);
            Route::match(['delete', 'post'], '/security/blocked-ips/{id}/delete', [AdminController::class, 'deleteBlockedIp']);
            Route::delete('/security/blocked-ips/{id}', [AdminController::class, 'deleteBlockedIp']);

            // إدارة البلاغات
            Route::get('/reports', [AdminController::class, 'reports']);
            Route::get('/reports/{id}', [AdminController::class, 'showReport']);
            Route::match(['put', 'post'], '/reports/{id}', [AdminController::class, 'updateReport']);
            Route::match(['delete', 'post'], '/reports/{id}/delete', [AdminController::class, 'deleteReport']);
            Route::delete('/reports/{id}', [AdminController::class, 'deleteReport']);

            // التحليلات المتقدمة
            Route::get('/analytics/advanced', [AdminController::class, 'advancedAnalytics']);

            // إدارة الإشعارات والتعاميم
            Route::get('/notifications', [AdminController::class, 'notifications']);
            Route::post('/notifications', [AdminController::class, 'storeNotification']);
            Route::match(['delete', 'post'], '/notifications/{id}/delete', [AdminController::class, 'deleteNotification']);
            Route::delete('/notifications/{id}', [AdminController::class, 'deleteNotification']);
            Route::post('/notifications/mark-read', [AdminController::class, 'markAllNotificationsRead']);
        });
    });
});