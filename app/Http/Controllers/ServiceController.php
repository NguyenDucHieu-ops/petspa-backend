<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServicePrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ServiceController extends Controller
{
    // 1. Lấy danh sách
    public function index()
    {
        $services = Service::with('prices')->orderBy('created_at', 'desc')->get();
        return response()->json($services);
    }

    // 2. Xem chi tiết
    public function show($id)
    {
        $service = Service::with('prices')->find($id);
        if (!$service) {
            return response()->json(['message' => 'Không tìm thấy dịch vụ'], 404);
        }
        return response()->json($service);
    }

    // 3. Thêm mới (VALIDATE CHẶT CHẼ + TIẾNG VIỆT)
    public function store(Request $request)
    {
        // Validate cơ bản với thông báo tiếng Việt
        $request->validate([
            'name' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'type' => 'in:grooming,vet_exam',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'prices' => 'nullable|string'
        ], [
            'name.required' => 'Tên dịch vụ không được để trống.',
            'duration_minutes.required' => 'Thời lượng không được để trống.',
            'duration_minutes.min' => 'Thời lượng phải lớn hơn 0 phút.',
            'image.mimes' => 'Ảnh phải có định dạng jpeg, png, jpg hoặc gif.',
            'image.max' => 'Dung lượng ảnh tối đa là 2MB.'
        ]);

        DB::beginTransaction();
        try {
            // --- BƯỚC 1: Validate nội dung Bảng giá ---
            $pricesArray = [];
            if ($request->filled('prices')) {
                $decoded = json_decode($request->prices, true);
                
                if (!is_array($decoded)) {
                    return response()->json(['message' => 'Dữ liệu bảng giá lỗi định dạng'], 422);
                }
                
                $pricesArray = $decoded;

                foreach ($pricesArray as $index => $p) {
                    $row = $index + 1;
                    $minW = isset($p['min_weight']) ? floatval($p['min_weight']) : 0;
                    $maxW = isset($p['max_weight']) ? floatval($p['max_weight']) : 0;
                    $price = isset($p['price']) ? floatval($p['price']) : 0;

                    if ($price < 0) {
                        return response()->json(['message' => "Dòng $row: Giá tiền không được là số âm!"], 422);
                    }
                    if ($minW < 0 || $maxW < 0) {
                        return response()->json(['message' => "Dòng $row: Cân nặng không được là số âm!"], 422);
                    }
                    if ($maxW > 0 && $maxW <= $minW) {
                        return response()->json(['message' => "Dòng $row: Cân nặng tối đa phải lớn hơn tối thiểu!"], 422);
                    }
                }
            }

            // --- BƯỚC 2: Lưu Service ---
            $data = $request->only(['name', 'description', 'duration_minutes', 'type']);
            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('services', 'public');
            }
            
            $service = Service::create($data);

            // --- BƯỚC 3: Lưu Prices ---
            foreach ($pricesArray as $p) {
                $service->prices()->create([
                    'min_weight' => $p['min_weight'] ?? 0,
                    'max_weight' => $p['max_weight'] ?? 0,
                    'price' => $p['price'] ?? 0
                ]);
            }

            DB::commit();
            return response()->json($service->load('prices'), 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Lỗi tạo dịch vụ: " . $e->getMessage());
            return response()->json(['message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
        }
    }

    // 4. Cập nhật (VALIDATE CHẶT CHẼ + TIẾNG VIỆT)
    public function update(Request $request, $id)
    {
        $service = Service::find($id);
        if (!$service) return response()->json(['message' => 'Không tìm thấy'], 404);

        $request->validate([
            'name' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'name.required' => 'Tên dịch vụ không được để trống.',
            'duration_minutes.required' => 'Thời lượng không được để trống.',
            'duration_minutes.min' => 'Thời lượng phải lớn hơn 0 phút.',
        ]);

        DB::beginTransaction();
        try {
            $pricesArray = [];
            if ($request->has('prices')) {
                $decoded = json_decode($request->prices, true);
                if (is_array($decoded)) {
                    $pricesArray = $decoded;
                    foreach ($pricesArray as $index => $p) {
                        $row = $index + 1;
                        $minW = isset($p['min_weight']) ? floatval($p['min_weight']) : 0;
                        $maxW = isset($p['max_weight']) ? floatval($p['max_weight']) : 0;
                        $price = isset($p['price']) ? floatval($p['price']) : 0;

                        if ($price < 0) return response()->json(['message' => "Dòng $row: Giá tiền không được âm!"], 422);
                        if ($minW < 0 || $maxW < 0) return response()->json(['message' => "Dòng $row: Cân nặng không được âm!"], 422);
                    }
                }
            }

            $data = $request->only(['name', 'description', 'duration_minutes', 'type']);
            if ($request->hasFile('image')) {
                if ($service->image) Storage::disk('public')->delete($service->image);
                $data['image'] = $request->file('image')->store('services', 'public');
            }
            $service->update($data);

            if ($request->has('prices')) {
                $service->prices()->delete();
                foreach ($pricesArray as $p) {
                    $service->prices()->create([
                        'min_weight' => $p['min_weight'] ?? 0,
                        'max_weight' => $p['max_weight'] ?? 0,
                        'price' => $p['price'] ?? 0
                    ]);
                }
            }

            DB::commit();
            return response()->json($service->load('prices'));

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi cập nhật: ' . $e->getMessage()], 500);
        }
    }

    // 5. Xóa dịch vụ
    public function destroy($id)
    {
        $service = Service::find($id);
        if (!$service) return response()->json(['message' => 'Không tìm thấy'], 404);

        try {
            if ($service->image) {
                Storage::disk('public')->delete($service->image);
            }
            $service->prices()->delete();
            $service->delete();

            return response()->json(['message' => 'Đã xóa thành công']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Không thể xóa: ' . $e->getMessage()], 500);
        }
    }
}