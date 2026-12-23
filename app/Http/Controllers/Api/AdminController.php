<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Article;
use App\Models\Category;
use App\Models\Report;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\QuizResult;
use App\Models\LoginActivity;
use App\Models\AuditLog;
use App\Models\BlockedIp;
use App\Models\AdminNotification;

class AdminController extends Controller
{
    // ================= 1. الإحصائيات العامة =================
    public function stats()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'usersCount' => User::count(),
                'articlesCount' => Article::count(),
                'categoriesCount' => Category::count(),
                'quizzesCount' => Quiz::count(),
                'pendingReportsCount' => Report::where('status', 'pending')->count(),
            ]
        ]);
    }

    // ================= 2. إدارة المستخدمين =================
    public function users(Request $request)
    {
        $query = User::withCount(['quizResults', 'bookmarkedArticles']);

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $users = $query->latest()->get()->map(function ($u) {
            return [
                'id' => $u->id,
                'fullName' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
                'role' => $u->role,
                'status' => $u->status,
                'avatar' => $u->avatar,
                'createdAt' => $u->created_at->format('Y-m-d'),
                'quizzesCount' => $u->quiz_results_count ?? 0,
                'bookmarksCount' => $u->bookmarked_articles_count ?? 0,
            ];
        });

        return response()->json(['status' => 'success', 'data' => $users]);
    }

    public function showUser($id)
    {
        $user = User::with(['quizResults.quiz:id,title', 'bookmarkedArticles:id,title,slug'])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'fullName' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'avatar' => $user->avatar,
                'createdAt' => $user->created_at->format('Y-m-d H:i'),
                'quizzes' => $user->quizResults->map(function ($q) {
                    return [
                        'quizTitle' => $q->quiz ? $q->quiz->title : 'اختبار محذوف',
                        'score' => $q->score . ' / ' . $q->total,
                        'percentage' => $q->percentage . '%',
                        'date' => $q->created_at->format('Y-m-d'),
                    ];
                }),
                'bookmarks' => $user->bookmarkedArticles->map(function ($b) {
                    return [
                        'id' => $b->id,
                        'title' => $b->title,
                        'slug' => $b->slug,
                    ];
                }),
            ]
        ]);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'fullName' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:super_admin,admin,editor,moderator,user',
            'status' => 'required|in:active,suspended',
        ]);

        $user->name = $validated['fullName'];
        $user->username = $validated['username'];
        $user->email = strtolower($validated['email']);
        $user->role = $validated['role'];
        $user->status = $validated['status'];

        if (!empty($request->password)) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'تعديل بيانات مستخدم',
            'details' => "تم تحديث بيانات المستخدم ({$user->name}) والرتبة إلى ({$user->role})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم تحديث بيانات المستخدم بنجاح']);
    }

    public function updateUserRole(Request $request, $id)
    {
        $request->validate(['role' => 'required|in:super_admin,admin,editor,moderator,user']);
        $user = User::findOrFail($id);
        $user->role = $request->role;
        $user->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'تعديل رتبة',
            'details' => "تم تعديل رتبة ({$user->name}) إلى ({$user->role})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم تحديث رتبة المستخدم بنجاح']);
    }

    public function toggleUserStatus($id)
    {
        $user = User::findOrFail($id);
        $user->status = $user->status === 'active' ? 'suspended' : 'active';
        $user->save();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'admin_name' => request()->user()->name,
            'action' => 'تغيير حالة حساب',
            'details' => "تم تغيير حالة حساب ({$user->name}) إلى ({$user->status})",
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'statusText' => $user->status,
            'message' => 'تم تغيير حالة الحساب بنجاح'
        ]);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        $userName = $user->name;
        $user->delete();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'admin_name' => request()->user()->name,
            'action' => 'حذف مستخدم',
            'details' => "تم حذف حساب المستخدم ({$userName}) نهائياً",
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم حذف المستخدم بنجاح']);
    }

    // ================= 3. إدارة المقالات =================
    public function storeArticle(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'categoryId' => 'required|exists:categories,id',
            'description' => 'required|string',
            'content' => 'required|string',
            'readTime' => 'nullable|string',
            'image' => 'nullable|string',
            'status' => 'nullable|in:published,draft',
        ]);

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . rand(100, 999),
            'category_id' => $validated['categoryId'],
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'description' => $validated['description'],
            'content' => $validated['content'],
            'read_time' => $validated['readTime'] ?? '4 دقائق',
            'image' => $validated['image'] ?? 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=800&auto=format&fit=crop',
            'status' => $validated['status'] ?? 'published',
            'published_at' => now()->format('Y-m-d'),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'نشر مقال',
            'details' => "تم نشر مقال جديد: ({$article->title})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم نشر المقال بنجاح', 'data' => $article], 201);
    }

    public function deleteArticle($id)
    {
        $article = Article::findOrFail($id);
        $title = $article->title;
        $article->delete();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'admin_name' => request()->user()->name,
            'action' => 'حذف مقال',
            'details' => "تم حذف مقال: ({$title})",
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم حذف المقال بنجاح']);
    }

    // ================= 4. إدارة الاختبارات والأسئلة والتحليلات =================
    public function adminQuizzes()
    {
        $quizzes = Quiz::withCount(['questions', 'results'])->latest()->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'title' => $q->title,
                'description' => $q->description,
                'difficulty' => $q->difficulty,
                'timeEstimate' => $q->time_estimate,
                'status' => $q->status,
                'questionsCount' => $q->questions_count,
                'submissionsCount' => $q->results_count,
            ];
        });

        return response()->json(['status' => 'success', 'data' => $quizzes]);
    }

    public function storeQuiz(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'difficulty' => 'required|in:سهل,متوسط,صعب',
            'time_estimate' => 'required|string',
            'status' => 'required|in:published,draft',
        ]);

        $quiz = Quiz::create($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'إنشاء اختبار',
            'details' => "تم إنشاء اختبار جديد: ({$quiz->title})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم إنشاء الاختبار بنجاح', 'data' => $quiz], 201);
    }

    public function updateQuiz(Request $request, $id)
    {
        $quiz = Quiz::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'difficulty' => 'required|in:سهل,متوسط,صعب',
            'time_estimate' => 'required|string',
            'status' => 'required|in:published,draft',
        ]);

        $quiz->update($validated);

        return response()->json(['status' => 'success', 'message' => 'تم تحديث الاختبار بنجاح', 'data' => $quiz]);
    }

    public function deleteQuiz($id)
    {
        $quiz = Quiz::findOrFail($id);
        $title = $quiz->title;
        $quiz->delete();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'admin_name' => request()->user()->name,
            'action' => 'حذف اختبار',
            'details' => "تم حذف اختبار: ({$title}) وكافة أسئلته ونتائجه",
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم حذف الاختبار بنجاح']);
    }

    public function quizQuestions($quizId)
    {
        $questions = Question::where('quiz_id', $quizId)->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'questionText' => $q->question_text,
                'options' => $q->options,
                'correctAnswer' => $q->correct_answer,
                'explanation' => $q->explanation,
            ];
        });

        return response()->json(['status' => 'success', 'data' => $questions]);
    }

    public function storeQuestion(Request $request, $quizId)
    {
        $quiz = Quiz::findOrFail($quizId);

        $validated = $request->validate([
            'questionText' => 'required|string',
            'options' => 'required|array|min:2|max:4',
            'correctAnswer' => 'required|integer|min:0|max:3',
            'explanation' => 'nullable|string',
        ]);

        $question = $quiz->questions()->create([
            'question_text' => $validated['questionText'],
            'options' => $validated['options'],
            'correct_answer' => $validated['correctAnswer'],
            'explanation' => $validated['explanation'] ?? '',
        ]);

        return response()->json(['status' => 'success', 'message' => 'تمت إضافة السؤال بنجاح', 'data' => $question], 201);
    }

    public function deleteQuestion($id)
    {
        $question = Question::findOrFail($id);
        $question->delete();

        return response()->json(['status' => 'success', 'message' => 'تم حذف السؤال بنجاح']);
    }

    public function quizAnalytics()
    {
        $totalSubmissions = QuizResult::count();
        $avgScore = round(QuizResult::avg('percentage') ?? 0);
        $passedCount = QuizResult::where('percentage', '>=', 60)->count();
        $passRate = $totalSubmissions > 0 ? round(($passedCount / $totalSubmissions) * 100) : 0;

        $recentResults = QuizResult::with(['user:id,name,username', 'quiz:id,title'])
            ->latest()
            ->take(15)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'userName' => $r->user ? $r->user->name : 'مستخدم محذوف',
                    'userHandle' => $r->user ? $r->user->username : 'unknown',
                    'quizTitle' => $r->quiz ? $r->quiz->title : 'اختبار محذوف',
                    'score' => $r->score . ' / ' . $r->total,
                    'percentage' => $r->percentage,
                    'completedAt' => $r->created_at->format('Y-m-d H:i'),
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => [
                'totalSubmissions' => $totalSubmissions,
                'avgScore' => $avgScore,
                'passRate' => $passRate,
                'recentResults' => $recentResults,
            ]
        ]);
    }

    // ================= 5. مركز الأمن والحماية السيبراني =================
    public function securityOverview()
    {
        $totalLogins = LoginActivity::count();
        $failedLogins = LoginActivity::where('status', 'failed')->count();
        $activeSessions = DB::table('personal_access_tokens')->count();
        $blockedIpsCount = BlockedIp::count();
        $auditLogsCount = AuditLog::count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'totalLogins' => $totalLogins,
                'failedLogins' => $failedLogins,
                'activeSessions' => $activeSessions,
                'blockedIpsCount' => $blockedIpsCount,
                'auditLogsCount' => $auditLogsCount,
                'systemHealth' => '100%',
                'encryptionType' => 'Bcrypt + AES-256',
            ]
        ]);
    }

    public function loginLogs()
    {
        $logs = LoginActivity::latest()->take(30)->get()->map(function ($log) {
            return [
                'id' => $log->id,
                'email' => $log->email,
                'status' => $log->status,
                'ipAddress' => $log->ip_address ?? '127.0.0.1',
                'userAgent' => Str::limit($log->user_agent, 45) ?? 'Chrome / Windows',
                'createdAt' => $log->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json(['status' => 'success', 'data' => $logs]);
    }

    public function auditLogs()
    {
        $logs = AuditLog::latest()->take(30)->get()->map(function ($log) {
            return [
                'id' => $log->id,
                'adminName' => $log->admin_name,
                'action' => $log->action,
                'details' => $log->details,
                'ipAddress' => $log->ip_address ?? '127.0.0.1',
                'createdAt' => $log->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json(['status' => 'success', 'data' => $logs]);
    }

    public function activeSessions()
    {
        $sessions = DB::table('personal_access_tokens')
            ->join('users', 'personal_access_tokens.tokenable_id', '=', 'users.id')
            ->select(
                'personal_access_tokens.id',
                'users.name as userName',
                'users.email as userEmail',
                'users.role as userRole',
                'personal_access_tokens.name as deviceName',
                'personal_access_tokens.last_used_at as lastUsed',
                'personal_access_tokens.created_at as createdAt'
            )
            ->latest('personal_access_tokens.created_at')
            ->get();

        return response()->json(['status' => 'success', 'data' => $sessions]);
    }

    public function revokeSession($tokenId)
    {
        DB::table('personal_access_tokens')->where('id', $tokenId)->delete();
        return response()->json(['status' => 'success', 'message' => 'تم إنهاء الجلسة بنجاح وفصل الاتصال.']);
    }

    public function blockedIps()
    {
        $ips = BlockedIp::latest()->get();
        return response()->json(['status' => 'success', 'data' => $ips]);
    }

    public function storeBlockedIp(Request $request)
    {
        $validated = $request->validate([
            'ipAddress' => 'required|string|unique:blocked_ips,ip_address',
            'reason' => 'required|string',
        ]);

        $blocked = BlockedIp::create([
            'ip_address' => $validated['ipAddress'],
            'reason' => $validated['reason'],
            'blocked_by' => $request->user()->name,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'حظر عنوان IP',
            'details' => "تم حظر الـ IP: ({$blocked->ip_address}) بسبب: ({$blocked->reason})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم حظر عنوان الـ IP بنجاح', 'data' => $blocked], 201);
    }

    public function deleteBlockedIp($id)
    {
        $blocked = BlockedIp::findOrFail($id);
        $ip = $blocked->ip_address;
        $blocked->delete();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'admin_name' => request()->user()->name,
            'action' => 'فك حظر IP',
            'details' => "تم فك الحظر عن عنوان IP: ({$ip})",
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم فك الحظر بنجاح']);
    }

    // ================= 6. إدارة البلاغات والتحليلات =================
    public function reports(Request $request)
    {
        $query = Report::query();

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('severity') && $request->severity !== 'all') {
            $query->where('severity', $request->severity);
        }

        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->has('search') && !empty($request->search)) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('subject', 'like', "%{$s}%")
                  ->orWhere('details', 'like', "%{$s}%")
                  ->orWhere('reporter_name', 'like', "%{$s}%")
                  ->orWhere('reported_url', 'like', "%{$s}%");
            });
        }

        $reports = $query->latest()->get()->map(function ($r) {
            return [
                'id' => $r->id,
                'reporterName' => $r->reporter_name ?? 'مستخدم مجهول',
                'type' => $r->type,
                'severity' => $r->severity ?? 'medium',
                'subject' => $r->subject,
                'reportedUrl' => $r->reported_url,
                'details' => $r->details,
                'adminNotes' => $r->admin_notes,
                'status' => $r->status,
                'createdAt' => $r->created_at->format('Y-m-d H:i'),
            ];
        });

        return response()->json(['status' => 'success', 'data' => $reports]);
    }

    public function showReport($id)
    {
        $r = Report::findOrFail($id);
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $r->id,
                'reporterName' => $r->reporter_name ?? 'مستخدم مجهول',
                'type' => $r->type,
                'severity' => $r->severity ?? 'medium',
                'subject' => $r->subject,
                'reportedUrl' => $r->reported_url,
                'details' => $r->details,
                'adminNotes' => $r->admin_notes,
                'status' => $r->status,
                'createdAt' => $r->created_at->format('Y-m-d H:i'),
            ]
        ]);
    }

    public function updateReport(Request $request, $id)
    {
        $report = Report::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|string',
            'severity' => 'required|in:low,medium,high,critical',
            'adminNotes' => 'nullable|string',
        ]);

        $report->status = $validated['status'];
        $report->severity = $validated['severity'];
        $report->admin_notes = $validated['adminNotes'] ?? $report->admin_notes;
        $report->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'معالجة بلاغ',
            'details' => "تم تحديث حالة البلاغ #{$report->id} إلى ({$report->status})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم تحديث حالة البلاغ بنجاح', 'data' => $report]);
    }

    public function deleteReport($id)
    {
        $report = Report::findOrFail($id);
        $report->delete();
        return response()->json(['status' => 'success', 'message' => 'تم حذف البلاغ بنجاح']);
    }

    public function advancedAnalytics(Request $request)
    {
        $totalUsers = User::count();
        $totalArticles = Article::count();
        $totalQuizzes = Quiz::count();
        $totalSubmissions = QuizResult::count();
        $resolvedReports = Report::where('status', 'resolved')->count();
        $totalReports = Report::count();
        $resolutionRate = $totalReports > 0 ? round(($resolvedReports / $totalReports) * 100) : 100;

        $categoriesPopularity = Category::withCount('articles')->get()->map(function ($c) {
            return [
                'name' => $c->name,
                'count' => $c->articles_count,
            ];
        });

        $topArticles = Article::with('category:id,name')->latest()->take(5)->get()->map(function ($a) {
            return [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category ? $a->category->name : 'عام',
                'readTime' => $a->read_time,
                'publishedAt' => $a->published_at,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => [
                'totalUsers' => $totalUsers,
                'totalArticles' => $totalArticles,
                'totalQuizzes' => $totalQuizzes,
                'totalSubmissions' => $totalSubmissions,
                'resolutionRate' => $resolutionRate,
                'avgScore' => round(QuizResult::avg('percentage') ?? 0),
                'categoriesPopularity' => $categoriesPopularity,
                'topArticles' => $topArticles,
            ]
        ]);
    }

    // ================= 7. مركز الإشعارات والتعاميم (المرحلة 8) =================
    public function notifications(Request $request)
    {
        $query = AdminNotification::query();

        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->has('target') && $request->target !== 'all') {
            $query->where('target_role', $request->target);
        }

        $notifications = $query->latest()->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'type' => $n->type,
                'targetRole' => $n->target_role,
                'sentBy' => $n->sent_by,
                'isRead' => (bool)$n->is_read,
                'createdAt' => $n->created_at->format('Y-m-d H:i'),
            ];
        });

        return response()->json(['status' => 'success', 'data' => $notifications]);
    }

    public function storeNotification(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:security_alert,announcement,update,urgent',
            'targetRole' => 'required|in:all,admin,user,moderator',
        ]);

        $notification = AdminNotification::create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'type' => $validated['type'],
            'target_role' => $validated['targetRole'],
            'sent_by' => $request->user()->name,
            'is_read' => false,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => 'إرسال إشعار',
            'details' => "تم إرسال إشعار: ({$notification->title}) للمجموعة ({$notification->target_role})",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'تم إرسال الإشعار وتعميمه بنجاح', 'data' => $notification], 201);
    }

    public function deleteNotification($id)
    {
        $notification = AdminNotification::findOrFail($id);
        $notification->delete();

        return response()->json(['status' => 'success', 'message' => 'تم حذف الإشعار بنجاح']);
    }

    public function markAllNotificationsRead()
    {
        AdminNotification::where('is_read', false)->update(['is_read' => true]);
        return response()->json(['status' => 'success', 'message' => 'تم تعيين جميع الإشعارات كمقروءة']);
    }
}
