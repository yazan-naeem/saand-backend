<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\QuizResult;

class QuizController extends Controller
{
    // قائمة الاختبارات
    public function index()
    {
        $quizzes = Quiz::withCount('questions')->where('status', 'published')->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'title' => $q->title,
                'description' => $q->description,
                'difficulty' => $q->difficulty,
                'timeEstimate' => $q->time_estimate,
                'questionsCount' => $q->questions_count,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $quizzes
        ]);
    }

    // جلب الاختبار مع أسئلته
    public function show($id)
    {
        $quiz = Quiz::with('questions')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'difficulty' => $quiz->difficulty,
                'timeEstimate' => $quiz->time_estimate,
                'questions' => $quiz->questions->map(function ($q) {
                    return [
                        'id' => $q->id,
                        'questionText' => $q->question_text,
                        'options' => $q->options,
                        'correctAnswer' => $q->correct_answer,
                        'explanation' => $q->explanation,
                    ];
                })
            ]
        ]);
    }

    // تسليم الاختبار وحفظ النتيجة
    public function submit(Request $request, $id)
    {
        $request->validate([
            'score' => 'required|integer',
            'total' => 'required|integer',
            'percentage' => 'required|integer',
        ]);

        $quiz = Quiz::findOrFail($id);
        $user = $request->user();

        $result = QuizResult::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'score' => $request->score,
            'total' => $request->total,
            'percentage' => $request->percentage,
            'completed_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم حفظ نتيجة الاختبار بنجاح',
            'data' => [
                'id' => $result->id,
                'quizId' => $quiz->id,
                'quizTitle' => $quiz->title,
                'score' => $result->score,
                'total' => $result->total,
                'percentage' => $result->percentage,
                'completedAt' => $result->created_at->format('Y-m-d'),
            ]
        ]);
    }

    // استرجاع سجل اختبارات المستخدم
    public function userResults(Request $request)
    {
        $results = $request->user()->quizResults()->with('quiz:id,title')->latest()->get()->map(function ($res) {
            return [
                'id' => $res->id,
                'quizId' => $res->quiz_id,
                'quizTitle' => $res->quiz ? $res->quiz->title : 'اختبار وعي',
                'score' => $res->score,
                'total' => $res->total,
                'percentage' => $res->percentage,
                'completedAt' => $res->created_at->format('Y-m-d'),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $results
        ]);
    }
}
