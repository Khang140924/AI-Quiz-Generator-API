<?php
// services/AIService.php

class AIService {
    // API Key (Luôn để trống hoặc dùng tham chiếu, thực tế nên dùng file .env)
    private $api_key = "YOUR_GEMINI_API_KEY_HERE"; 
    
    // BẮT BUỘC: Đổi hẳn về kênh v1 (Ổn định 100%) thay vì v1beta
    // Kênh v1beta (thử nghiệm) của Google Cloud hiện đang gặp lỗi không tìm thấy models với API Key này
    private $api_url = "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=";

    /**
     * Gửi văn bản cho AI và yêu cầu trả về danh sách câu hỏi trắc nghiệm
     */
    public function generateQuestions($text) {
        $prompt = "Dựa vào đoạn văn bản sau, hãy tạo ra 5 câu hỏi trắc nghiệm. " .
                  "Mỗi câu có 4 đáp án và chỉ rõ đáp án đúng. " .
                  "TRẢ VỀ KẾT QUẢ BẰNG ĐỊNH DẠNG JSON TÙY CHỈNH THEO CẤU TRÚC CHÍNH XÁC SAU, " .
                  "KHÔNG THÊM BẤT KỲ VĂN BẢN NÀO KHÁC BÊN NGOÀI BỞI VÌ TÔI CẦN PARSE JSON:\n" .
                  "[\n" .
                  "  {\n" .
                  "    \"question_text\": \"Nội dung câu hỏi?\",\n" .
                  "    \"option_a\": \"Đáp án A\",\n" .
                  "    \"option_b\": \"Đáp án B\",\n" .
                  "    \"option_c\": \"Đáp án C\",\n" .
                  "    \"option_d\": \"Đáp án D\",\n" .
                  "    \"correct_answer\": \"A\" (Chỉ một ký tự A, B, C hoặc D)\n" .
                  "  }\n" .
                  "]\n\n" .
                  "Văn bản nguồn (Raw Text):\n" . $text;

        // Payload (Cấu trúc dữ liệu) theo chuẩn của Gemini API v1 (Stable)
        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.7
                // Lưu ý: Bản v1 Stable không dùng responseMimeType. AI sẽ tự trả JSON theo Prompt.
            ]
        ];

        // 1. Khởi tạo cURL (Client URL Library)
        $ch = curl_init();
        
        // 2. Thiết lập cấu hình cURL (cURL Options)
        // Nối API Key vào đuôi URL theo chuẩn Gemini
        curl_setopt($ch, CURLOPT_URL, $this->api_url . $this->api_key);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Trả về chuỗi thay vì in trực tiếp ra màn hình
        curl_setopt($ch, CURLOPT_POST, true); // Phương thức POST
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload)); // Gắn theo dữ liệu JSON
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json"
        ]);
        
        // FIX LỖI LOCALHOST: XAMPP mặc định thiếu file chứng chỉ SSL (cacert.pem) 
        // Nên khi cURL gọi đến Google (https) sẽ bị từ chối kết nối.
        // Giải pháp tạm thời cho môi trường phát triển: Bỏ qua check SSL
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Giới hạn 30s tránh treo server 

        // 3. Thực thi request
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch); // Lấy lỗi cURL nếu có
        curl_close($ch);

        // Xử lý lỗi HTTP hoặc lỗi từ API
        if ($http_code !== 200 || !$response) {
            // Ghi log chi tiết ra file text ở cùng thư mục để dễ kiểm tra
            $debug_msg = "CURL Error: " . $curl_error . "\nHTTP Code: " . $http_code . "\nResponse: " . $response;
            file_put_contents(__DIR__ . '/gemini_error_log.txt', $debug_msg);
            
            error_log("CURL/API Error: " . $curl_error . " - HTTP Code: " . $http_code);
            return false;
        }

        // Parse JSON trả về từ API AI (Cấu trúc mảng của Gemini)
        $responseData = json_decode($response, true);
        
        // Lấy text deep bên trong mảng cấu trúc phức tạp của Gemini
        $ai_content = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';
        
        // Data cleaning (Làm sạch dữ liệu): Đề phòng AI lồng chuỗi markdown
        $ai_content = preg_replace('/```json|```/i', '', $ai_content);
        $ai_content = trim($ai_content);

        // Parse (Phân tích) chuỗi chứa Array JSON thành mảng PHP theo đúng format mình cần
        $questions_array = json_decode($ai_content, true);

        // Kiểm tra xem parse có thành công không
        if (json_last_error() === JSON_ERROR_NONE) {
            return $questions_array;
        }

        return false;
    }
}
?>
