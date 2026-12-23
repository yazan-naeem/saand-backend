<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Article;

class ArticleController extends Controller
{
    // جلب قائمة المقالات مع الفلترة والبحث
    public function index(Request $request)
    {
        $query = Article::with('category:id,name,slug')
            ->where('status', 'published');

        // البحث بالعنوان أو الوصف
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // الفلترة حسب التصنيف
        if ($request->has('category') && !empty($request->category)) {
            $query->where('category_id', $request->category);
        }

        // الترتيب
        $sort = $request->get('sort', 'newest');
        if ($sort === 'oldest') {
            $query->orderBy('published_at', 'asc');
        } else {
            $query->orderBy('published_at', 'desc');
        }

        $articles = $query->get()->map(function ($article) {
            return [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'categoryId' => $article->category_id,
                'categoryName' => $article->category ? $article->category->name : 'أمن عام',
                'description' => $article->description,
                'image' => $article->image,
                'author' => $article->author_name,
                'publishedAt' => $article->published_at,
                'readTime' => $article->read_time,
                'status' => $article->status,
            ];
        });

        return response()->json([
            'status' => 'success',
            'count' => $articles->count(),
            'data' => $articles
        ]);
    }

    // جلب مقال بواسطة الـ slug مع المقالات ذات الصلة
    public function show($slug)
    {
        $article = Article::with('category:id,name,slug')
            ->where('slug', $slug)
            ->first();

        if (!$article) {
            return response()->json([
                'status' => 'error',
                'message' => 'المقال المطلوب غير موجود'
            ], 404);
        }

        // مقالات ذات صلة
        $related = Article::where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->where('status', 'published')
            ->take(2)
            ->get()
            ->map(function ($rel) {
                return [
                    'id' => $rel->id,
                    'title' => $rel->title,
                    'slug' => $rel->slug,
                    'categoryName' => $rel->category ? $rel->category->name : '',
                    'description' => $rel->description,
                    'image' => $rel->image,
                    'author' => $rel->author_name,
                    'publishedAt' => $rel->published_at,
                    'readTime' => $rel->read_time,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'categoryId' => $article->category_id,
                'categoryName' => $article->category ? $article->category->name : '',
                'description' => $article->description,
                'content' => $article->content,
                'image' => $article->image,
                'author' => $article->author_name,
                'publishedAt' => $article->published_at,
                'readTime' => $article->read_time,
                'relatedArticles' => $related
            ]
        ]);
    }

    // تبديل حفظ المقال في المفضلة للمستخدم المسجل
    public function toggleBookmark(Request $request, $id)
    {
        $user = $request->user();
        $article = Article::findOrFail($id);

        $exists = $user->bookmarkedArticles()->where('article_id', $id)->exists();

        if ($exists) {
            $user->bookmarkedArticles()->detach($id);
            $bookmarked = false;
            $message = 'تمت إزالة المقال من المفضلة';
        } else {
            $user->bookmarkedArticles()->attach($id);
            $bookmarked = true;
            $message = 'تم حفظ المقال في مفضلتك';
        }

        return response()->json([
            'status' => 'success',
            'bookmarked' => $bookmarked,
            'message' => $message,
            'bookmarks' => $user->bookmarkedArticles()->pluck('articles.id')
        ]);
    }
}
