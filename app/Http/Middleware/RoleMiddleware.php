<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  mixed ...$roles
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // 1. CHUẨN HOÁ ROLE (Xử lý trường hợp Legacy data của Lễ tân Lan Phương)
        // Nếu database role rỗng nhưng có cờ is_receptionist -> Coi là receptionist
        $userRole = $user->role;
        if (empty($userRole) && $user->is_receptionist) {
            $userRole = 'receptionist';
        }

        // 2. Tách chuỗi role yêu cầu từ routes (vd: 'admin|receptionist')
        $requiredRoles = [];
        foreach ($roles as $roleString) {
            $parts = explode('|', $roleString);
            foreach ($parts as $p) {
                $requiredRoles[] = trim($p);
            }
        }
        $requiredRoles = array_unique($requiredRoles);

        // 3. KIỂM TRA QUYỀN
        // Admin luôn được qua
        if ($userRole === 'admin') {
            return $next($request);
        }

        // Kiểm tra role hiện tại có nằm trong danh sách cho phép không
        if (in_array($userRole, $requiredRoles)) {
            return $next($request);
        }

        // 4. CHẶN NẾU KHÔNG ĐÚNG QUYỀN
        return response()->json([
            'message' => 'Forbidden: Bạn không có quyền thực hiện thao tác này.',
            'debug_info' => [
                'your_role' => $userRole,
                'required' => $requiredRoles
            ]
        ], 403);
    }
}