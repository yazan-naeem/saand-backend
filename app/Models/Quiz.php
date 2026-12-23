<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'difficulty',
        'time_estimate',
        'status',
    ];

    // علاقة الأسئلة التابعة للاختبار (مهمة لحساب عدد الأسئلة withCount)
    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    // علاقة نتائج الاختبارات
    public function results()
    {
        return $this->hasMany(QuizResult::class);
    }
}
