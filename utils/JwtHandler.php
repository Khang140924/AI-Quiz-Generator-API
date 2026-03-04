<?php
// utils/JwtHandler.php

class JwtHandler {
    // Chuỗi bí mật (Secret Key) dùng để mã hóa chữ ký. 
    // Trong thực tế nên đưa vào file .env để bảo mật.
    private $secret = 'ai_quiz_super_secret_key_2026!'; 

    /**
     * Mã hóa (Encode) dữ liệu thành chuỗi JWT Token
     */
    public function encode($payload) {
        // 1. Header (Phần đầu): Khai báo loại token và thuật toán
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $base64UrlHeader = $this->base64UrlEncode($header);

        // 2. Payload (Phần dữ liệu thực tế mang theo - VD: user_id)
        $base64UrlPayload = $this->base64UrlEncode(json_encode($payload));

        // 3. Signature (Chữ ký điện tử): Tránh việc token bị client giả mạo
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret, true);
        $base64UrlSignature = $this->base64UrlEncode($signature);

        // Ghép 3 phần lại bằng dấu chấm (.)
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    /**
     * Giải mã và xác thực (Decode & Verify) JWT Token
     */
    public function decode($jwt) {
        $parts = explode('.', $jwt);
        // Token JWT chuẩn phải có chính xác 3 phần
        if (count($parts) !== 3) {
            return false;
        }

        list($base64UrlHeader, $base64UrlPayload, $base64UrlSignature) = $parts;

        // Băm lại Header và Payload bằng secret key để kiểm tra chữ ký
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret, true);
        $expectedSignature = $this->base64UrlEncode($signature);

        // Nếu chữ ký khớp (Token hợp lệ, không bị sửa đổi)
        if (hash_equals($expectedSignature, $base64UrlSignature)) {
            $payload = json_decode($this->base64UrlDecode($base64UrlPayload), true);
            
            // Validate Expiration time (Kiểm tra token đã hết hạn chưa)
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false; // Token expired (Đã hết hạn)
            }
            return $payload;
        }
        return false;
    }

    // Helper: Chuyển Base64 chuẩn sang Base64Url (thân thiện với URL, bỏ ký tự ++/==)
    private function base64UrlEncode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    // Helper: Giải mã Base64Url
    private function base64UrlDecode($data) {
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }
}
?>
