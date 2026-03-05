<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactReplyMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule; // <--- Cần import dòng này để validate Topic

class ContactController extends Controller
{
    // 1. Khách gửi liên hệ (Có ảnh & Chủ đề)
    public function store(Request $request)
    {
        // Danh sách các Topic hợp lệ (phải khớp với value ở Frontend)
        $allowedTopics = ['Tuvan', 'DatLich', 'KhieuNai', 'TuyenDung', 'Khac'];

        $request->validate([
            'name' => 'required|string|max:100|min:2',
            'email' => 'required|email|max:255',
            // Regex bắt buộc số điện thoại VN (10 số, bắt đầu bằng 03,05,07,08,09)
            'phone' => ['required', 'regex:/^(0)(3|5|7|8|9)[0-9]{8}$/'], 
            'topic' => ['required', Rule::in($allowedTopics)], // Chỉ nhận topic trong danh sách cho phép
            'message' => 'required|string|min:10|max:2000', // Nội dung không quá ngắn/dài
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // Max 5MB
        ], [
            // Custom thông báo lỗi tiếng Việt
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.min' => 'Tên quá ngắn.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'topic.in' => 'Chủ đề không hợp lệ.',
            'message.required' => 'Vui lòng nhập nội dung.',
            'message.min' => 'Nội dung cần ít nhất 10 ký tự.',
            'image.max' => 'Ảnh không được quá 5MB.',
            'image.image' => 'File tải lên phải là hình ảnh.',
        ]);

        $data = $request->only(['name', 'email', 'phone', 'topic', 'message']);

        // Xử lý upload ảnh khách hàng
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('contact_uploads', 'public');
            $data['image'] = $path;
        }

        Contact::create($data);

        return response()->json(['message' => 'Gửi liên hệ thành công!']);
    }

    // 2. Lấy danh sách
    public function index()
    {
        return response()->json(Contact::orderBy('created_at', 'desc')->get());
    }

    // 3. Trả lời (Có thể gửi kèm ảnh)
    public function reply(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);
        
        // Validate dữ liệu trả lời
        $request->validate([
            'reply' => 'required|string|min:5',
            'reply_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120'
        ]);

        $user = Auth::user();
        $updateData = [
            'admin_reply' => $request->reply,
            'status' => 'replied',
            'replied_by' => $user->name . ' (' . ucfirst($user->role) . ')'
        ];

        // Xử lý ảnh admin trả lời
        if ($request->hasFile('reply_image')) {
            $path = $request->file('reply_image')->store('contact_replies', 'public');
            $updateData['reply_image'] = $path;
        }

        // Cập nhật Database
        $contact->update($updateData);

        // Gửi Mail
        try {
            Mail::to($contact->email)->send(
                new ContactReplyMail(
                    $contact, 
                    $request->reply, 
                    $updateData['reply_image'] ?? null
                )
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Mail Error: " . $e->getMessage());
        }

        return response()->json(['message' => 'Đã trả lời và gửi mail thành công!']);
    }

    // 4. Xóa liên hệ
    public function destroy($id)
    {
        $contact = Contact::findOrFail($id);
        
        // Xóa ảnh lưu trong storage nếu có để giải phóng dung lượng
        if ($contact->image && Storage::disk('public')->exists($contact->image)) {
            Storage::disk('public')->delete($contact->image);
        }
        if ($contact->reply_image && Storage::disk('public')->exists($contact->reply_image)) {
            Storage::disk('public')->delete($contact->reply_image);
        }

        $contact->delete();

        return response()->json(['message' => 'Đã xóa liên hệ!']);
    }
}