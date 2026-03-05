<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthRecord;
use App\Models\Pet;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf; // Thư viện PDF

class HealthRecordController extends Controller
{
    // 1. Lấy lịch sử (Đã thêm BẢO MẬT)
    public function getPetHistory(Request $request, $petId)
    {
        $pet = Pet::find($petId);
        if (!$pet) return response()->json(['message' => 'Không tìm thấy thú cưng'], 404);

        $user = $request->user();

        // 🔒 BẢO MẬT: Nếu là khách hàng, chỉ được xem Pet của chính mình
        if ($user->role === 'customer' && $pet->user_id !== $user->id) {
            return response()->json(['message' => 'Bạn không có quyền xem hồ sơ này'], 403);
        }

        $records = HealthRecord::where('pet_id', $petId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($record) {
                return [
                    'id' => $record->id,
                    'date' => $record->created_at->format('d/m/Y'),
                    'full_date' => $record->created_at,
                    'weight' => $record->weight,
                    'vaccine' => $record->vaccine_name,
                    'condition' => $record->condition,
                    'note' => $record->notes,
                    'next_vaccine_date' => $record->next_vaccine_date ? date('d/m/Y', strtotime($record->next_vaccine_date)) : null,
                    'type' => $record->vaccine_name ? 'vaccine' : 'checkup'
                ];
            });

        return response()->json([
            'pet_info' => $pet->load('user'), // Load thêm thông tin chủ để in PDF
            'records' => $records
        ]);
    }

    // 2. Lưu mới (Giữ nguyên)
    public function store(Request $request)
    {
        $data = $request->validate([
            'pet_id' => 'required|exists:pets,id',
            'weight' => 'required|numeric',
            'condition' => 'nullable|string',
            'vaccine_name' => 'nullable|string',
            'vaccine_date' => 'nullable|date',
            'next_vaccine_date' => 'nullable|date',
            'notes' => 'nullable|string'
        ]);
        
        $record = HealthRecord::create($data);
        return response()->json($record, 201);
    }

    // 3. 🗑️ XÓA BẢN GHI (Mới)
    public function destroy(Request $request, $id)
    {
        // Chỉ Admin, Staff, Vet mới được xóa (Khách không được xóa)
        if ($request->user()->role === 'customer') {
            return response()->json(['message' => 'Bạn không có quyền xóa'], 403);
        }

        $record = HealthRecord::findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Đã xóa bản ghi thành công']);
    }

    // 4. 🖨️ XUẤT PDF (Mới)
    public function exportPdf(Request $request, $petId)
    {
        $pet = Pet::with('user')->find($petId);
        
        // Check bảo mật lại lần nữa
        $user = $request->user();
        if ($user->role === 'customer' && $pet->user_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $records = HealthRecord::where('pet_id', $petId)->orderBy('created_at', 'desc')->get();

        // Load view và render PDF
        $pdf = Pdf::loadView('exports.health-record', compact('pet', 'records'));
        
        // Tên file khi tải về
        return $pdf->download('ho-so-suc-khoe-'.$pet->code.'.pdf');
    }
}