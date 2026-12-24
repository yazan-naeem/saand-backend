<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    // تسجيل حساب جديد
    public function register(Request $request)
    {
        try {
            $validated = $request->validate([
                'fullName' => 'required|string|max:255',
                'username' => 'required|string|max:50|unique:users,username',
                'email' => 'required|string|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'avatar' => 'nullable|string',
                'role' => 'nullable|string',
            ]);

            $user = User::create([
                'name' => $validated['fullName'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'] ?? 'user',
                'status' => 'active',
                'avatar' => $validated['avatar'] ?? null,
            ]);

            $token = $user->createToken('saand_auth_token')->plainTextToken;

            return response()->json([
                'status' => 'success',
                'message' => 'تم إنشاء الحساب بنجاح',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'fullName' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                ]
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ التسجيل: ' . $e->getMessage() . ' في سطر ' . $e->getLine()
            ], 200);
        }
    }

    // تسجيل الدخول المحمي (يعيد الخطأ بدقة دون حظر CORS)
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|string',
                'password' => 'required|string',
            ]);

            $identifier = strtolower(trim($request->email));

            // البحث بالبريد أو اسم المستخدم
            $user = User::where('email', $identifier)
                ->orWhere('username', $identifier)
                ->first();

            // 1. حساب غير مسجل
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'هذا الحساب غير مسجل لدينا في قاعدة البيانات. يرجى إنشاء حساب جديد أولاً.'
                ], 200);
            }

            // 2. حساب معطل
            if ($user->status === 'suspended') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'هذا الحساب معطّل من قِبل إدارة المنصة. تواصل مع الدعم الفني.'
                ], 200);
            }

            // 3. كلمة مرور خاطئة
            if (!Hash::check($request->password, $user->password)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'كلمة المرور غير صحيحة. يرجى التأكد والمحاولة مجدداً.'
                ], 200);
            }

            // 4. توليد التوكن
            $token = $user->createToken('saand_auth_token')->plainTextToken;

            return response()->json([
                'status' => 'success',
                'message' => 'تم تسجيل الدخول بنجاح',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'fullName' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                ]
            ]);
        } catch (\Throwable $e) {
            // التقاط الخطأ الداخلي وإرساله فوراً في نص صريح
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في سيرفر لارافيل: ' . $e->getMessage() . ' (في ملف ' . basename($e->getFile()) . ' سطر ' . $e->getLine() . ')'
            ], 200);
        }
    }

    public function me(Request $request)
    {
        try {
            $user = $request->user();
            $bookmarks = [];
            try {
                $bookmarks = $user->bookmarkedArticles()->pluck('articles.id');
            } catch (\Throwable $e) {}

            return response()->json([
                'status' => 'success',
                'user' => [
                    'id' => $user->id,
                    'fullName' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                    'bookmarks' => $bookmarks,
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 200);
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'fullName' => 'sometimes|required|string|max:255',
                'username' => 'sometimes|required|string|max:50|unique:users,username,' . $user->id,
                'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $user->id,
                'avatar' => 'nullable|string',
                'newPassword' => 'nullable|string|min:6',
            ]);

            if (isset($validated['fullName'])) $user->name = $validated['fullName'];
            if (isset($validated['username'])) $user->username = $validated['username'];
            if (isset($validated['email'])) $user->email = strtolower($validated['email']);
            if (array_key_exists('avatar', $validated)) $user->avatar = $validated['avatar'];
            if (!empty($validated['newPassword'])) $user->password = Hash::make($validated['newPassword']);

            $user->save();

            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث بياناتك بنجاح',
                'user' => [
                    'id' => $user->id,
                    'fullName' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 200);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'success',
            'message' => 'تم تسجيل الخروج بنجاح'
        ]);
    }
}
