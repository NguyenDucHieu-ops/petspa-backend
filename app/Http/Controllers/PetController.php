<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\PetTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
class PetController extends Controller
{
    /**
     * API lấy danh sách Tags tính cách.
     */
    public function getAvailableTags()
    {
        return response()->json(PetTag::all());
    }
    
    /**
     * Lấy danh sách thú cưng.
     * - Khách hàng: Chỉ thấy của mình.
     * - Staff/Admin: Thấy của khách hàng nếu truyền lên user_id.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Mặc định: Lấy thú cưng của người đang đăng nhập
        $targetUserId = $user->id;

        // Danh sách các role nhân viên có quyền xem của người khác
        $staffRoles = ['admin', 'staff', 'vet', 'receptionist'];

        // Nếu là Nhân viên VÀ có gửi user_id lên (từ POS/Admin)
        if (in_array($user->role, $staffRoles) && $request->has('user_id')) {
            $targetUserId = $request->input('user_id');
        }

        // Truy vấn dữ liệu
        $pets = Pet::where('user_id', $targetUserId)
            ->with('tags')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($pets);
    }
    
    /**
     * Thêm thú cưng mới (Hỗ trợ upload photo và tags).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string',
            'weight' => 'required|numeric',
            'species' => 'in:dog,cat',
            'age_month' => 'nullable|integer',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', 
            'tags' => 'nullable|string', 
            'owner_id' => 'nullable|exists:users,id' 
        ]);
        
        $data = $request->only(['name', 'weight', 'species', 'age_month']);
        
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('pet_photos', 'public');
        }
        
        // Xác định chủ sở hữu
        $ownerId = $user->id;
        $staffRoles = ['admin', 'staff', 'vet', 'receptionist'];
        if (in_array($user->role, $staffRoles) && $request->has('owner_id')) {
            $ownerId = $request->input('owner_id');
        }

        // Tạo Pet
        $pet = Pet::create(array_merge($data, ['user_id' => $ownerId]));

        // Xử lý Tags
        if ($request->filled('tags')) {
            $tagsArray = json_decode($request->tags, true); 
            if (is_array($tagsArray)) {
                $pet->tags()->sync($tagsArray);
            }
        }
        
        return response()->json($pet->load('tags'), 201);
    }

    /**
     * Xem chi tiết một bé Pet.
     */
    public function show($id)
    {
        return response()->json(Pet::with('tags')->findOrFail($id));
    }

    /**
     * Cập nhật thông tin Pet.
     */
    public function update(Request $request, $id)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        
        // Staff/Admin được quyền sửa tất cả, Khách chỉ sửa của mình
        $staffRoles = ['admin', 'staff', 'vet', 'receptionist'];
        
        if (in_array($user->role, $staffRoles)) {
            $pet = Pet::findOrFail($id);
        } else {
            // Sử dụng Query Builder trực tiếp để tránh lỗi pets() method
            $pet = Pet::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        }
        
        $request->validate([
            'name' => 'required|string',
            'weight' => 'required|numeric',
            'species' => 'in:dog,cat',
            'age_month' => 'nullable|integer',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', 
            'tags' => 'nullable|string'
        ]);

        $data = $request->except(['tags', '_method', 'photo']); 
        
        if ($request->hasFile('photo')) {
            if ($pet->photo) {
                Storage::disk('public')->delete($pet->photo);
            }
            $data['photo'] = $request->file('photo')->store('pet_photos', 'public');
        }
        
        $pet->update($data);
        
        if ($request->filled('tags')) {
            $tagsArray = json_decode($request->tags, true);
            if (is_array($tagsArray)) {
                $pet->tags()->sync($tagsArray);
            }
        } else {
            if ($request->has('tags')) {
                 $pet->tags()->sync([]);
            }
        }

        return response()->json($pet->load('tags'));
    }

    /**
     * Xóa hồ sơ thú cưng.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $staffRoles = ['admin', 'staff', 'vet', 'receptionist'];
        
        if (in_array($user->role, $staffRoles)) {
            $pet = Pet::findOrFail($id);
        } else {
            $pet = Pet::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        }
        
        if ($pet->photo) {
            Storage::disk('public')->delete($pet->photo);
        }
        
        $pet->delete();
        return response()->json(['message' => 'Đã xóa hồ sơ thú cưng']);
    }

    /**
     * Tìm kiếm thú cưng cho Admin/Staff (Phục vụ POS/Quản lý).
     */
    public function indexAdmin(Request $request)
    {
        $query = Pet::with('user');

        if ($request->keyword) {
            $keyword = $request->keyword;
            $query->where('name', 'like', "%{$keyword}%")
                  ->orWhereHas('user', function ($q) use ($keyword) {
                      $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                  });
        }

        return response()->json($query->latest()->paginate(20));
    }

    /**
     * CRM Automation: Gợi ý đặt lịch lại cho khách hàng sau 14 ngày.
     */
  /**
 * CRM Automation: Gợi ý đặt lịch lại cho khách hàng sau 3 ngày trở lên.
 */
public function getServiceReminders(Request $request)
{
    /** @var \App\Models\User $user */
    $user = $request->user();
    if (!$user) return response()->json([]);

    try {
        $pets = Pet::where('user_id', $user->id)
            ->with(['bookings' => function($q) {
                $q->whereIn('status', ['finished', 'completed'])
                  ->orderBy('booking_time', 'desc');
            }])->get();

        $reminders = [];
        foreach ($pets as $pet) {
            $lastBooking = $pet->bookings->first();
            if ($lastBooking) {
                $lastDate = Carbon::parse($lastBooking->booking_time);
                // 🔥 Dùng diffInDays và ép kiểu (int) để lấy số nguyên
                $daysSinceLastService = (int) Carbon::now()->diffInDays($lastDate);

                if ($daysSinceLastService >= 1) { 
                    $reminders[] = [
                        'pet_id' => $pet->id,
                        'pet_name' => $pet->name,
                        'pet_photo' => $pet->photo,
                        'days_ago' => $daysSinceLastService, // Chắc chắn là số nguyên
                        'message' => "Đã {$daysSinceLastService} ngày kể từ lần cuối bé {$pet->name} đi làm đẹp. Đặt lịch ngay hôm nay nhé!"
                    ];
                }
            }
        }
        return response()->json($reminders);
    } catch (\Exception $e) {
        Log::error("CRM Reminder Error: " . $e->getMessage());
        return response()->json(['message' => 'Lỗi server'], 500);
    }
}
}
