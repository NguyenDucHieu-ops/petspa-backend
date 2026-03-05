<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReviewController extends Controller
{
    // 1. Phản hồi đánh giá (Admin)
    public function reply(Request $request, $id)
    {
        if (Auth::user()->role === 'customer') {
             return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'reply' => 'required|string|max:1000',
        ]);

        $review = Review::findOrFail($id);
        $review->admin_reply = $request->reply;
        $review->save();

        return response()->json([
            'message' => 'Đã gửi phản hồi thành công!', 
            'review' => $review
        ]);
    }

    // 2. Lấy danh sách đánh giá (Đã fix lỗi đường dẫn ảnh)
    public function index(Request $request)
    {
        $averageRating = Review::avg('rating');
        $totalReviews = Review::count();
        $finalAverageRating = $totalReviews > 0 ? round($averageRating, 1) : 0.0;

        $reviews = Review::with(['user', 'booking.service', 'booking.stylist'])
            ->latest()
            ->paginate(15);

        // Lấy URL gốc chuẩn từ request hiện tại (Tự động nhận IP)
        $baseUrl = request()->root(); 

        $reviews->getCollection()->transform(function ($review) use ($baseUrl) {
            
            // --- XỬ LÝ ẢNH DỊCH VỤ (Service Image) ---
            $serviceImage = null;
            $service = $review->booking->service ?? null;

            if ($service && $service->image) {
                if (str_starts_with($service->image, 'http')) {
                    $serviceImage = $service->image;
                } else {
                    $serviceImage = $baseUrl . '/storage/' . ltrim($service->image, '/');
                }
            }

            // --- XỬ LÝ ẢNH KHÁCH REVIEW (Review Image) ---
            $reviewImage = null;
            if ($review->image) {
                 if (str_starts_with($review->image, 'http')) {
                    $reviewImage = $review->image;
                } else {
                    $reviewImage = $baseUrl . '/storage/' . ltrim($review->image, '/');
                }
            }

            return [
                'id' => $review->id,
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'image' => $reviewImage, // Ảnh khách tải lên
                'admin_reply' => $review->admin_reply,
                'created_at' => $review->created_at,
                'user_id' => $review->user_id,
                'user_name' => $review->user->name ?? 'Khách ẩn danh',
                'user_avatar' => $review->user->avatar ?? null,
                'service_name' => $service ? $service->name : 'Dịch vụ đã xóa',
                'service_image' => $serviceImage, // Ảnh dịch vụ
                'booking_id' => $review->booking_id,
                'staff_name' => $review->booking->stylist->name ?? 'N/A',
            ];
        });

        return response()->json([
            'meta' => [
                'average_rating' => $finalAverageRating,
                'total_reviews' => $totalReviews,
            ],
            'data' => $reviews->items(),
            'reviews_pagination' => $reviews,
        ]);
    }

    // 3. Gửi đánh giá (Khách hàng)
    public function store(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
            'image'   => 'nullable|image|max:5120' // Validate ảnh tối đa 5MB
        ]);

        $user = $request->user();

        $booking = Booking::where('id', $request->booking_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($booking->status !== 'finished' && $booking->status !== 'completed') {
            return response()->json(['message' => 'Đơn hàng chưa hoàn thành, chưa được đánh giá!'], 403);
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return response()->json(['message' => 'Bạn đã đánh giá đơn này rồi.'], 409);
        }

        $limitDays = 4; 
        $completionTime = Carbon::parse($booking->updated_at);
        $daysPassed = now()->diffInDays($completionTime);

        if ($daysPassed > $limitDays) {
            return response()->json([
                'message' => "Rất tiếc, thời hạn đánh giá ($limitDays ngày) đã kết thúc."
            ], 403);
        }

        // Xử lý upload ảnh
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('reviews', 'public');
        }

        $review = Review::create([
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'staff_id' => $booking->stylist_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'image' => $imagePath // Lưu đường dẫn ảnh
        ]);

        return response()->json(['message' => 'Đánh giá thành công!', 'data' => $review], 201);
    }
}