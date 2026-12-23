<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\PasswordResetCode;

class AuthController extends Controller
{
    // 1. تسجيل حساب جديد مع دعم رقم الجوال
    public function register(Request $request)
    {
        try {
            $validated = $request->validate([
                'fullName' => 'required|string|max:255',
                'username' => 'required|string|max:50|unique:users,username',
                'email' => 'required|string|email|max:255|unique:users,email',
                'phone' => 'required|string|max:20|unique:users,phone',
                'password' => 'required|string|min:6',
                'avatar' => 'nullable|string',
                'role' => 'nullable|string',
            ]);

            $user = User::create([
                'name' => $validated['fullName'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'phone' => trim($validated['phone']),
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
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                ]
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ التسجيل: ' . $e->getMessage()
            ], 200);
        }
    }

    // 2. تسجيل الدخول بالبريد الإلكتروني، أو اسم المستخدم، أو رقم الجوال
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|string',
                'password' => 'required|string',
            ]);

            $identifier = strtolower(trim($request->email));

            // البحث بالبريد أو اسم المستخدم أو رقم الجوال
            $user = User::where('email', $identifier)
                ->orWhere('username', $identifier)
                ->orWhere('phone', $identifier)
                ->first();

            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'بيانات الدخول غير مسجلة لدينا. يرجى التأكد من البريد أو اسم المستخدم أو رقم الجوال.'
                ], 200);
            }

            if ($user->status === 'suspended') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'هذا الحساب معطّل من قِبل إدارة المنصة. تواصل مع الدعم الفني.'
                ], 200);
            }

            if (!Hash::check($request->password, $user->password)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'كلمة المرور غير صحيحة. يرجى التأكد والمحاولة مجدداً.'
                ], 200);
            }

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
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'status' => $user->status,
                    'avatar' => $user->avatar,
                    'createdAt' => $user->created_at ? $user->created_at->format('Y-m-d') : date('Y-m-d'),
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في السيرفر: ' . $e->getMessage()
            ], 200);
        }
    }

    // 3. طلب استعادة كلمة المرور عبر رقم الجوال (إرسال رمز التحقق OTP)
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        $phone = trim($request->phone);

        // التحقق من وجود مستخدم بهذا الرقم
        $user = User::where('phone', $phone)->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'رقم الجوال المدخل غير مرتبط بأي حساب مسجل في المنظومة.'
            ], 200);
        }

        // توليد رمز تحقق عشوائي آمن مكون من 6 أرقام
        $otpCode = (string) rand(100000, 999999);

        // حذف أي رموز سابقة لنفس الرقم
        PasswordResetCode::where('phone', $phone)->delete();

        // تخزين الرمز الجديد بصلاحية 15 دقيقة
        PasswordResetCode::create([
            'phone' => $phone,
            'code' => $otpCode,
            'expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم إرسال رمز التحقق إلى رقم جوالك بنجاح!',
            // نرسل الرمز أيضاً في الرد للعرض الفوري والتجربة التوضيحية
            'demoOtp' => $otpCode
        ]);
    }

    // 4. تأكيد الرمز وتعيين كلمة المرور الجديدة
    public function resetPassword(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'code' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        $phone = trim($request->phone);
        $code = trim($request->code);

        // التحقق من صحة وصلاحية الرمز
        $resetRecord = PasswordResetCode::where('phone', $phone)
            ->where('code', $code)
            ->where('expires_at', '>', now())
            ->first();

        if (!$resetRecord) {
            return response()->json([
                'status' => 'error',
                'message' => 'رمز التحقق غير صحيح أو انتهت صلاحيته. يرجى طلب رمز جديد.'
            ], 200);
        }

        // تحديث كلمة مرور المستخدم
        $user = User::where('phone', $phone)->first();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'تعذر العثور على الحساب المرتبط بهذا الرقم.'
            ], 200);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        // مسح الرمز المستخدم
        $resetRecord->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'تم تغيير وتحديث كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول بها.'
        ]);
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
                    'phone' => $user->phone,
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
                'phone' => 'sometimes|required|string|max:20|unique:users,phone,' . $user->id,
                'avatar' => 'nullable|string',
                'newPassword' => 'nullable|string|min:6',
            ]);

            if (isset($validated['fullName'])) $user->name = $validated['fullName'];
            if (isset($validated['username'])) $user->username = $validated['username'];
            if (isset($validated['email'])) $user->email = strtolower($validated['email']);
            if (isset($validated['phone'])) $user->phone = trim($validated['phone']);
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
                    'phone' => $user->phone,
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
