<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Pet;
// Class Event (đã bọc try-catch nên nếu chưa có cũng không lỗi)
use App\Events\MessageSent; 
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB; // <--- Đã thêm thư viện DB
use Carbon\Carbon;

class ChatController extends Controller
{
    // =========================================================================
    // 1. CẤU HÌNH CÔNG CỤ (TOOLS)
    // =========================================================================
    private function getToolsSchema()
    {
        return [
            'function_declarations' => [
                [
                    'name' => 'get_services',
                    'description' => 'Lấy danh sách tất cả dịch vụ, giá tiền và thời gian thực hiện.',
                    'parameters' => ['type' => 'OBJECT', 'properties' => (object)[]]
                ],
                [
                    'name' => 'get_hot_services', // <--- TOOL MỚI
                    'description' => 'Lấy danh sách Top 3 dịch vụ được đặt nhiều nhất để gợi ý cho khách hàng khi họ phân vân.',
                    'parameters' => ['type' => 'OBJECT', 'properties' => (object)[]]
                ],
                [
                    'name' => 'check_schedule',
                    'description' => 'Kiểm tra lịch trống của Spa hoặc của nhân viên cụ thể vào một ngày nào đó.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'date' => ['type' => 'STRING', 'description' => 'Ngày cần xem (Định dạng YYYY-MM-DD). Nếu khách nói "hôm nay", hãy tự quy đổi.'],
                            'staff_name' => ['type' => 'STRING', 'description' => 'Tên bác sĩ hoặc nhân viên (nếu khách chỉ định).']
                        ],
                        'required' => ['date']
                    ]
                ],
                [
                    'name' => 'book_appointment',
                    'description' => 'Đặt lịch hẹn mới khi khách đã chốt thời gian, dịch vụ và tên thú cưng.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'pet_name' => ['type' => 'STRING', 'description' => 'Tên thú cưng của khách'],
                            'service_name' => ['type' => 'STRING', 'description' => 'Tên dịch vụ khách chọn'],
                            'date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                            'time' => ['type' => 'STRING', 'description' => 'HH:mm (24h)'],
                            'staff_name' => ['type' => 'STRING', 'description' => 'Tên nhân viên (Tùy chọn)']
                        ],
                        'required' => ['pet_name', 'service_name', 'date', 'time']
                    ]
                ],
                [
                    'name' => 'cancel_booking',
                    'description' => 'Hủy lịch hẹn sắp tới của khách.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'reason' => ['type' => 'STRING', 'description' => 'Lý do hủy (nếu có)']
                        ],
                        'required' => []
                    ]
                ]
            ]
        ];
    }

    // =========================================================================
    // 2. XỬ LÝ NGHIỆP VỤ (LOGIC THÔNG MINH)
    // =========================================================================
    
    private function handleGetServices()
    {
        $services = Service::with('prices')->get();
        if ($services->isEmpty()) return "Hiện hệ thống chưa có dịch vụ nào.";
        
        $info = "Danh sách dịch vụ bên em:\n";
        foreach ($services as $s) {
            $price = $s->prices->first() ? number_format($s->prices->first()->price) . 'đ' : 'Liên hệ';
            $info .= "- {$s->name} ({$s->duration_minutes} phút): Giá từ $price\n";
        }
        return $info;
    }

    // --- HÀM XỬ LÝ GỢI Ý DỊCH VỤ HOT (MỚI) ---
    private function handleGetHotServices()
    {
        // Lấy Top 3 dịch vụ hoàn thành nhiều nhất
        $topServices = Booking::select('service_id', DB::raw('count(*) as total'))
            ->whereIn('status', ['finished', 'completed'])
            ->groupBy('service_id')
            ->orderByDesc('total')
            ->limit(3)
            ->with('service')
            ->get();

        if ($topServices->isEmpty()) {
            return "Hiện tại chưa có đủ dữ liệu để xếp hạng dịch vụ hot. Em có thể giới thiệu các dịch vụ cơ bản như Cắt tỉa hoặc Tắm vệ sinh ạ.";
        }

        $info = "🔥 TOP DỊCH VỤ ĐƯỢC YÊU THÍCH NHẤT TẠI PETSPA 🔥\n";
        foreach ($topServices as $index => $item) {
            if ($item->service) {
                $price = $item->service->prices->first() ? number_format($item->service->prices->first()->price) . 'đ' : 'Liên hệ';
                $info .= ($index + 1) . ". " . $item->service->name . " (" . $item->total . " lượt đặt)\n";
                $info .= "   - Giá tham khảo: $price\n";
                $info .= "   - Phù hợp: " . ($item->service->description ?? "Chăm sóc toàn diện") . "\n";
            }
        }
        $info .= "\nBạn có muốn thử dịch vụ Top 1 không ạ?";
        return $info;
    }

    private function handleCheckSchedule($args)
    {
        $dateStr = $args['date'] ?? date('Y-m-d');
        try {
            $date = Carbon::parse($dateStr);
        } catch (\Exception $e) { $date = Carbon::now(); }

        $staffName = $args['staff_name'] ?? null;

        $query = Booking::whereDate('booking_time', $date->format('Y-m-d'))
            ->whereIn('status', ['booked', 'confirmed', 'pending']);
        
        if ($staffName) {
            $query->whereHas('stylist', function($q) use ($staffName) {
                $q->where('name', 'like', "%{$staffName}%");
            });
        }

        $busyBookings = $query->get();

        $busySlots = [];
        foreach ($busyBookings as $bk) {
            $time = Carbon::parse($bk->booking_time)->format('H:i');
            $staff = $bk->stylist ? $bk->stylist->name : 'Nhân viên';
            $busySlots[] = "$time ($staff đang bận)";
        }

        if (empty($busySlots)) {
            return "Ngày {$date->format('d/m')} hiện tại ĐANG TRỐNG LỊCH cả ngày ạ. Bạn muốn đặt giờ nào cũng được (8:00 - 20:00).";
        }

        return "Lịch ngày {$date->format('d/m')} hiện tại như sau:\n" .
               "⛔ Các giờ đã kín: " . implode(', ', $busySlots) . "\n" .
               "✅ Các khung giờ khác vẫn còn trống ạ.";
    }

    private function handleBookAppointment($args, $userId)
    {
        $tz = 'Asia/Ho_Chi_Minh';
        $now = Carbon::now($tz);

        $pet = Pet::where('user_id', $userId)->where('name', 'like', "%{$args['pet_name']}%")->first();
        if (!$pet) return "❌ Mình không tìm thấy bé tên '{$args['pet_name']}' trong hồ sơ. Bạn kiểm tra lại tên giúp mình nhé?";

        $service = Service::where('name', 'like', "%{$args['service_name']}%")->first();
        if (!$service) return "❌ Bên mình chưa có dịch vụ '{$args['service_name']}'. Bạn xem lại danh sách dịch vụ giúp mình nha.";

        $staffId = null;
        if (!empty($args['staff_name'])) {
            $staff = User::where('role', '!=', 'customer')
                ->where('name', 'like', "%{$args['staff_name']}%")
                ->first();
            if ($staff) $staffId = $staff->id;
            else return "❌ Không tìm thấy nhân viên tên '{$args['staff_name']}' ạ.";
        }

        try {
            $bookingTime = Carbon::parse("{$args['date']} {$args['time']}", $tz);
        } catch (\Exception $e) { return "❌ Định dạng ngày giờ không hợp lệ."; }

        if ($bookingTime->lt($now)) return "⚠️ Thời gian này đã trôi qua rồi bạn ơi.";
        if ($bookingTime->hour < 8 || $bookingTime->hour >= 20) return "⚠️ Spa chỉ mở cửa từ 8:00 đến 20:00 thôi ạ.";

        $query = Booking::where('booking_time', $bookingTime->setTimezone('UTC'))
            ->whereIn('status', ['booked', 'confirmed', 'pending']);
        
        if ($staffId) {
            $query->where('stylist_id', $staffId);
        }

        if ($query->exists()) {
            return "⚠️ Rất tiếc, vào lúc {$args['time']} thì " . ($staffId ? "nhân viên này" : "lịch") . " đã bị đặt rồi. Bạn đổi giờ khác giúp mình nhé?";
        }

        $booking = Booking::create([
            'code' => 'BK-' . strtoupper(uniqid()),
            'user_id' => $userId,
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'stylist_id' => $staffId,
            'booking_time' => $bookingTime, 
            'status' => 'pending',
            'final_price' => 0
        ]);

        $staffMsg = $staffId ? "(với {$args['staff_name']})" : "";
        return "✅ ĐÃ ĐẶT LỊCH THÀNH CÔNG!\n- Mã đơn: {$booking->code}\n- Bé: {$pet->name}\n- Dịch vụ: {$service->name}\n- Thời gian: {$bookingTime->format('H:i d/m/Y')} {$staffMsg}";
    }

    private function handleCancelBooking($args, $userId)
    {
        $booking = Booking::where('user_id', $userId)
            ->whereIn('status', ['booked', 'confirmed', 'pending'])
            ->where('booking_time', '>=', Carbon::now())
            ->orderBy('booking_time', 'asc')
            ->first();

        if (!$booking) return "Bạn hiện không có lịch hẹn nào sắp tới để hủy.";
        
        $booking->update(['status' => 'cancelled']);
        return "🗑️ Đã hủy thành công lịch hẹn #{$booking->code} (lúc {$booking->booking_time}) theo yêu cầu của bạn.";
    }

    // =========================================================================
    // 3. CORE LOGIC GEMINI (CÓ FIX LỖI SSL & CHECK KEY)
    // =========================================================================
    private function callGemini($history, $systemPrompt, $latestUserMsg, $currentUserId, $imageBase64 = null)
    {
        // 👇 1. ĐIỀN CỨNG KEY ĐỂ CHẮC CHẮN CHẠY (Sau này sửa về env sau)
        $apiKey = "AIzaSyA4HnYVOjh_7ecxwQOdLY-ARUv8Z9_Qgho"; 
        
        // 👇 2. CẬP NHẬT ĐÚNG TÊN MODEL BẠN THẤY TRONG ẢNH
        $modelName = 'gemini-2.5-flash'; 
        
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";

        $contents = [];
        foreach ($history as $msg) {
            $role = ($msg->user_id == $currentUserId) ? 'user' : 'model';
            $contents[] = ['role' => $role, 'parts' => [['text' => $msg->message]]];
        }

        $currentParts = [];
        if ($imageBase64) $currentParts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $imageBase64]];
        $currentParts[] = ['text' => $latestUserMsg];
        $contents[] = ['role' => 'user', 'parts' => $currentParts];

        $payload = [
            'contents' => $contents,
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'tools' => [$this->getToolsSchema()]
        ];

        try {
            // Dùng withoutVerifying để vượt qua lỗi SSL XAMPP
            $response = Http::withoutVerifying()->post($url, $payload);
            $result = $response->json();

            // Kiểm tra lỗi từ Google trả về
            if (isset($result['error'])) {
                Log::error("❌ Gemini API Error: " . json_encode($result['error']));
                return "Lỗi AI: " . $result['error']['message'];
            }

            $candidate = $result['candidates'][0] ?? null;
            if (!$candidate) {
                return "AI không phản hồi (Empty response).";
            }

            $functionCall = $candidate['content']['parts'][0]['functionCall'] ?? null;

            if ($functionCall) {
                $fnName = $functionCall['name'];
                $fnArgs = $functionCall['args'];
                $toolResult = "Không thực hiện được.";

                if ($fnName === 'get_services') $toolResult = $this->handleGetServices();
                elseif ($fnName === 'get_hot_services') $toolResult = $this->handleGetHotServices(); // <--- ĐÃ ĐĂNG KÝ HÀM MỚI
                elseif ($fnName === 'check_schedule') $toolResult = $this->handleCheckSchedule($fnArgs);
                elseif ($fnName === 'book_appointment') $toolResult = $this->handleBookAppointment($fnArgs, $currentUserId);
                elseif ($fnName === 'cancel_booking') $toolResult = $this->handleCancelBooking($fnArgs, $currentUserId);

                $contents[] = ['role' => 'model', 'parts' => [['functionCall' => $functionCall]]];
                $contents[] = ['role' => 'function', 'parts' => [['functionResponse' => ['name' => $fnName, 'response' => ['content' => $toolResult]]]]];
                
                $payload['contents'] = $contents;
                unset($payload['tools']);
                
                $response2 = Http::withoutVerifying()->post($url, $payload);
                $result2 = $response2->json();
                return $result2['candidates'][0]['content']['parts'][0]['text'] ?? $toolResult;
            }

            return $candidate['content']['parts'][0]['text'] ?? "Hệ thống đang bận.";
        } catch (\Exception $e) { 
            Log::error("❌ Exception Gemini: " . $e->getMessage());
            return "Lỗi kết nối AI: " . $e->getMessage(); 
        }
    }    
    
    public function store(Request $request)
    {
        set_time_limit(60); 
        try {
            $user = $request->user();
            $imageBase64 = null;
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageBase64 = base64_encode(file_get_contents($image));
            }

            // 1. Lưu tin nhắn User
            $msg = ChatMessage::create([
                'user_id' => $user->id, 
                'receiver_id' => $request->receiver_id, 
                'message' => $request->message ?? '[Ảnh]'
            ]);

            // 🔥 Bọc broadcast để không bị crash nếu chưa setup Pusher
            try {
                if (class_exists(MessageSent::class)) {
                    broadcast(new MessageSent($msg))->toOthers();
                }
            } catch (\Exception $e) { Log::warning("⚠️ Lỗi Broadcast User: " . $e->getMessage()); }

            // 2. Bot trả lời (Chỉ khi Customer nhắn)
            if ($user->role === 'customer') {
                $history = ChatMessage::where(function($q) use ($user) {
                    $q->where('user_id', $user->id)->orWhere('receiver_id', $user->id);
                })->orderBy('created_at', 'desc')->take(6)->get()->reverse();

                $today = Carbon::now('Asia/Ho_Chi_Minh')->format('l Y-m-d H:i');
                $pets = $user->pets->pluck('name')->implode(', ');

                // 👇 SYSTEM PROMPT CẬP NHẬT: DẠY AI DÙNG TOOL GỢI Ý
                $systemPrompt = "
                Bạn là Luna, lễ tân thông minh của PetSpa.
                - Hiện tại: $today (Múi giờ Việt Nam).
                - Khách hàng đang nuôi: $pets.
                - NHIỆM VỤ: Trả lời ngắn gọn, thân thiện, dùng emoji.
                - NẾU KHÁCH HỎI DỊCH VỤ/GIÁ -> Gọi tool `get_services`.
                - NẾU KHÁCH PHÂN VÂN/KHÔNG BIẾT CHỌN GÌ -> Gọi tool `get_hot_services` để gợi ý.
                - NẾU KHÁCH HỎI LỊCH -> Gọi tool `check_schedule`.
                ";

                $replyContent = $this->callGemini($history, $systemPrompt, $request->message, $user->id, $imageBase64);

                $botMsg = ChatMessage::create(['user_id' => 1, 'receiver_id' => $user->id, 'message' => $replyContent]);
                
                try {
                    if (class_exists(MessageSent::class)) {
                        broadcast(new MessageSent($botMsg));
                    }
                } catch (\Exception $e) { Log::warning("⚠️ Lỗi Broadcast Bot: " . $e->getMessage()); }
            }
            
            return response()->json($msg);

        } catch (\Exception $e) { 
            Log::error("❌ Lỗi Chat Controller: " . $e->getMessage());
            return response()->json(['error' => 'Server Error: ' . $e->getMessage()], 500); 
        }
    }

    public function index(Request $request) {
        $user = $request->user();
        $query = ChatMessage::query();

        if ($user->role === 'customer') {
            $query->where(function($q) use ($user) { 
                $q->where('user_id', $user->id)->orWhere('receiver_id', $user->id); 
            });
        } else {
            if ($request->has('customer_id')) {
                $customerId = $request->customer_id;
                $query->where(function($q) use ($customerId) {
                    $q->where('user_id', $customerId)->orWhere('receiver_id', $customerId);
                });
            }
        }
        return response()->json($query->orderBy('created_at', 'asc')->get());
    }
    
    public function conversations() { 
        $userIds = ChatMessage::where('user_id', '!=', 1)->distinct()->pluck('user_id')->toArray();
        $receiverIds = ChatMessage::whereNotNull('receiver_id')->distinct()->pluck('receiver_id')->toArray();
        $allIds = array_unique(array_merge($userIds, $receiverIds));

        $conversations = User::whereIn('id', $allIds)
            ->where('role', 'customer')
            ->select('id', 'name', 'avatar', 'email')
            ->get();

        return response()->json($conversations); 
    }
}