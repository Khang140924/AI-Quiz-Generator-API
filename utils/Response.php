<?php
// utils/Response.php

class Response {
    /**
     * Phương thức tĩnh để trả về phản hồi chuẩn JSON (Standard JSON Response)
     * 
     * @param int $statusCode   Mã trạng thái HTTP (HTTP Status Code ví dụ 200, 400, 401, 500)
     * @param string $message   Thông báo (Message) giải thích hoặc kết quả
     * @param mixed $data       Dữ liệu trả về bổ sung (nếu có - payload)
     */
    public static function json($statusCode, $message, $data = null) {
        // Thiết lập mã phản hồi (HTTP Status Code)
        http_response_code($statusCode);
        
        // Bắt buộc Client/Trình duyệt phải hiểu nội dung là JSON
        header('Content-Type: application/json; charset=utf-8');
        
        // Khởi tạo mảng cấu trúc phản hồi
        $response = [
            'status' => ($statusCode >= 200 && $statusCode < 300) ? 'success' : 'error',
            'message' => $message
        ];

        // Nếu có truyền data (dữ liệu), thêm vào response
        if ($data !== null) {
            $response['data'] = $data;
        }

        // Chuyển đổi mảng PHP sang chuỗi JSON và in ra
        echo json_encode($response);
        
        // Ngắt chương trình ngay lập tức để không in thêm rác (HTML/Text) phía sau
        exit();
    }
}
?>
