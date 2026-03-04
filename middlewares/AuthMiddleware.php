<?php
// middlewares/AuthMiddleware.php

require_once __DIR__ . '/../utils/JwtHandler.php';
require_once __DIR__ . '/../utils/Response.php';

class AuthMiddleware {
    /**
     * Xác thực (Authenticate) request thông qua JWT Token
     * Phương thức này sẽ được gọi trước bất kỳ API nào yêu cầu đăng nhập
     */
    public static function authenticate() {
        // Lấy danh sách Headers từ Request
        $headers = function_exists('apache_request_headers') ? apache_request_headers() : $_SERVER;
        
        $authHeader = '';
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        }

        // Kiểm tra định dạng chuẩn: "Bearer <token>"
        if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            Response::json(401, "Unauthorized (Lỗi xác thực): Không tìm thấy Token hợp lệ. Vui lòng gửi kèm 'Authorization: Bearer <token>' trong header.");
        }

        $token = $matches[1];
        
        $jwtHandler = new JwtHandler();
        $payload = $jwtHandler->decode($token);

        // Nếu token bị sai chữ ký hoặc đã hết hạn
        if (!$payload) {
            Response::json(401, "Unauthorized: Token không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại.");
        }

        // Trả về dữ liệu $payload (vd chứa user_id) để Controller có thể sử dụng
        return $payload;
    }
}
?>
