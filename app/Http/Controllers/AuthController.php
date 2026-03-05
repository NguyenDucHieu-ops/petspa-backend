<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    // Helper chuẩn hóa role
    private function normalizeUser($user) {
        if (!empty($user->role)) return $user;
        if ($user->is_receptionist) {
            $user->role = 'receptionist';
        } else {
            $user->role = 'staff'; 
        }
        return $user;
    }

    public function register(Request $request)
    {
        // 1. Validate dữ liệu đầu vào chặt chẽ
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => [
                'required', 
                'string', 
                'unique:users,phone', 
                // 👇 [ĐÃ SỬA] Regex này chấp nhận: 09xx... (10 số) hoặc 849xx... (11 số)
                'regex:/^(0|84)(3|5|7|8|9)[0-9]{8}$/' 
            ],
            'password' => 'required|string|min:6|confirmed', 
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.unique' => 'Email này đã được đăng ký tài khoản khác.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam (VD: 0912345678).',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không trùng khớp.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // 2. Tạo User
            $user = User::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'customer',
                'is_receptionist' => false,
                'customer_level' => 'Standard'
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Đăng ký thành công',
                'user' => $user,
                'token' => $token
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
        }
    }

    public function login(Request $request)
    {
        // 1. Validate sơ bộ
        $validator = Validator::make($request->all(), [
            'login' => 'required|string', 
            'password' => 'required|string',
        ], [
            'login.required' => 'Vui lòng nhập Email hoặc Số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // 2. Xác định xem người dùng nhập Email hay Phone
        $loginType = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        // 3. TÌM USER TRONG DATABASE TRƯỚC
        $user = User::where($loginType, $request->login)->first();

        // Trường hợp 1: Không tìm thấy User
        if (!$user) {
            return response()->json([
                'message' => 'Tài khoản chưa được đăng ký trong hệ thống.',
                'errors' => ['login' => ['Tài khoản chưa được đăng ký.']] 
            ], 422); 
        }

        // Trường hợp 2: Có User nhưng Sai mật khẩu
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu không chính xác.',
                'errors' => ['password' => ['Mật khẩu không chính xác.']]
            ], 422); 
        }

        // 4. Đăng nhập thành công (Tạo Token)
        $user = $this->normalizeUser($user); 
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công',
            'user' => $user,
            'token' => $token
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($this->normalizeUser($request->user()));
    }

    // 👇 [QUAN TRỌNG] HÀM CẬP NHẬT PROFILE MỚI
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:users,email,'.$user->id,
            'phone' => [
                'nullable',
                'string',
                'unique:users,phone,'.$user->id,
                'regex:/^(0|84)(3|5|7|8|9)[0-9]{8}$/' // 👇 Thêm Regex vào đây luôn cho chắc
            ],
            'birthday' => 'nullable|date|before:today',
            'address' => 'nullable|string|max:255',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // Max 5MB
        ], [
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam.',
            'birthday.before' => 'Ngày sinh không hợp lệ (phải nhỏ hơn ngày hiện tại).'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Lấy dữ liệu cần update
        $data = $request->only('name', 'email', 'phone', 'birthday', 'address');

        if ($request->hasFile('avatar')) {
            if ($user->avatar && !str_contains($user->avatar, 'ui-avatars.com')) {
                Storage::delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công',
            'user' => $this->normalizeUser($user)
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Đăng xuất thành công']);
    }

    // --- OTP LOGIC (Giữ nguyên) ---

    public function sendResetOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email để lấy lại mật khẩu.',
            'email.email' => 'Định dạng email không hợp lệ.',
            'email.exists' => 'Email này chưa được đăng ký trong hệ thống.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = $request->email;
        $otp = rand(100000, 999999); 

        Cache::put('otp_' . $email, $otp, 300);

        try {
            Mail::raw("Mã xác nhận đổi mật khẩu PetSpa của bạn là: $otp. Mã có hiệu lực trong 5 phút.", function ($message) use ($email) {
                $message->to($email)->subject('Mã xác nhận đổi mật khẩu - PetSpa');
            });
            
            return response()->json(['message' => 'Mã OTP đã được gửi. Vui lòng kiểm tra email.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi gửi mail: ' . $e->getMessage()], 500);
        }
    }

    public function resetPasswordWithOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|numeric|digits:6', 
            'password' => 'required|string|min:6|confirmed',
        ], [
            'email.required' => 'Thiếu thông tin email.',
            'email.exists' => 'Email không tồn tại.',
            'otp.required' => 'Vui lòng nhập mã OTP.',
            'otp.numeric' => 'Mã OTP phải là số.',
            'otp.digits' => 'Mã OTP phải có đúng 6 chữ số.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không trùng khớp.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cachedOtp = Cache::get('otp_' . $request->email);

        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return response()->json([
                'message' => 'Mã OTP không chính xác hoặc đã hết hạn.',
                'errors' => ['otp' => ['Mã OTP không chính xác hoặc đã hết hạn.']]
            ], 422);
        }

        $user = User::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        Cache::forget('otp_' . $request->email);

        return response()->json(['message' => 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.']);
    }

    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp'   => 'required|numeric|digits:6',
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email'    => 'Định dạng email không hợp lệ.',
            'otp.required'   => 'Vui lòng nhập mã OTP.',
            'otp.numeric'    => 'Mã OTP phải là số.',
            'otp.digits'     => 'Mã OTP phải có đúng 6 chữ số.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cachedOtp = Cache::get('otp_' . $request->email);

        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return response()->json([
                'message' => 'Mã OTP không chính xác hoặc đã hết hạn.',
                'errors' => ['otp' => ['Mã OTP không chính xác hoặc đã hết hạn.']]
            ], 422);
        }

        return response()->json(['message' => 'OTP hợp lệ.']);
    }
}