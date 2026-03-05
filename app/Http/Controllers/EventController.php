<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventReward;
use App\Models\UserVoucher; // 👈 Quan trọng: Import Model Voucher
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\LoyaltyTransaction;
use Illuminate\Support\Str; // 👈 Để sinh mã ngẫu nhiên

class EventController extends Controller
{
    // --- ADMIN ---
    public function index()
    {
        return Event::with('rewards')->orderBy('created_at', 'desc')->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'rewards' => 'required|array|min:1'
        ]);

        DB::beginTransaction();
        try {
            $event = Event::create([
                'name' => $request->name,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_active' => $request->is_active ?? false,
                'theme_color' => $request->theme_color ?? 'from-red-900 to-red-600',
            ]);

            foreach ($request->rewards as $reward) {
                $event->rewards()->create($reward);
            }

            DB::commit();
            return response()->json(['message' => 'Tạo sự kiện thành công', 'data' => $event]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function toggleStatus($id)
    {
        $event = Event::findOrFail($id);
        if (!$event->is_active) {
            Event::where('id', '!=', $id)->update(['is_active' => false]);
        }
        $event->update(['is_active' => !$event->is_active]);
        return response()->json(['message' => 'Đã cập nhật trạng thái']);
    }

    // --- CLIENT ---

    public function getActiveEvent()
    {
        $now = now();
        $event = Event::with('rewards')
            ->where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->first();

        if (!$event) return response()->json(null);

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'theme_color' => $event->theme_color,
            'is_active' => true,
            'start_date' => $event->start_date,
            'end_date' => $event->end_date,
        ]);
    }

    // 👇 API MỚI: Lấy danh sách Voucher của tôi
    public function getMyVouchers(Request $request) {
        $vouchers = UserVoucher::where('user_id', $request->user()->id)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json($vouchers);
    }

    public function playGame(Request $request)
    {
        $user = $request->user();
        
        $event = Event::with('rewards')->where('is_active', true)->first();
        if (!$event) return response()->json(['message' => 'Sự kiện đã kết thúc'], 400);

        // Logic Random
        $rewards = $event->rewards;
        $totalWeight = $rewards->sum('probability');
        if ($totalWeight <= 0) return response()->json(['message' => 'Cấu hình lỗi'], 500);

        $random = rand(1, $totalWeight);
        $currentWeight = 0;
        $winningReward = null;

        foreach ($rewards as $reward) {
            $currentWeight += $reward->probability;
            if ($random <= $currentWeight) {
                $winningReward = $reward;
                break;
            }
        }
        
        if (!$winningReward || ($winningReward->stock != -1 && $winningReward->stock <= 0)) {
            $winningReward = $rewards->where('type', 'lucky')->first();
        }

        // --- TRAO THƯỞNG ---
        if ($winningReward) {
            if ($winningReward->stock > 0) $winningReward->decrement('stock');

            // 1. Trúng Điểm
            if ($winningReward->type == 'point') {
                $user->increment('loyalty_points', $winningReward->value);
                LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'points_change' => $winningReward->value,
                    'transaction_type' => 'earned',
                    'reason' => 'Minigame: ' . $event->name
                ]);
            }

            // 2. 🔥 Trúng Voucher -> LƯU VÀO DB
            if ($winningReward->type == 'voucher') {
                $code = 'LUCKY-' . strtoupper(Str::random(6)); // Sinh mã ngẫu nhiên
                
                UserVoucher::create([
                    'user_id' => $user->id,
                    'code' => $code,
                    'name' => $winningReward->name,
                    'discount_value' => $winningReward->value,
                    'discount_type' => $winningReward->value > 100 ? 'fixed' : 'percent',
                    'expires_at' => now()->addDays(30), // Hạn 30 ngày
                    'is_used' => false
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'reward' => [
                'name' => $winningReward->name,
                'type' => $winningReward->type,
                'image' => $winningReward->image,
                'value' => $winningReward->value
            ],
            'others' => $rewards->where('id', '!=', $winningReward->id)
                                ->where('type', '!=', 'lucky')
                                ->take(5)
                                ->map(fn($r) => ['name' => $r->name, 'image' => $r->image])
                                ->values()
        ]);
    }
}