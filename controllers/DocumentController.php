<?php
// controllers/DocumentController.php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../models/Question.php';
require_once __DIR__ . '/../services/AIService.php';
require_once __DIR__ . '/../utils/Response.php';

class DocumentController {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /**
     * Nhận request từ User, lưu đoạn văn, gọi AI sinh Test, và lưu DB.
     */
    public function generateQuiz($user_id, $data) {
        // Validate
        if (empty($data['content']) || empty($data['title'])) {
            Response::json(400, "Vui lòng cung cấp title (Tiêu đề) và content (Nội dung văn bản) đầy đủ.");
        }

        // Bắt đầu Transaction (Cơ chế Giao dịch)
        // Mục đích: Nếu bất kỳ 1 insert nào lỗi (vd: lỗi mạng API, lỗi bảng Question), 
        // nó sẽ Rollback (Khôi phục) tất cả insert trước đó, đảm bảo DB không bị rác (rác document không có quiz).
        try {
            $this->db->beginTransaction();

            // Bước 1: Insert Document vào CSDL
            $document = new Document($this->db);
            $document->user_id = $user_id;
            $document->content = $data['content'];
            
            if (!$document->create()) {
                throw new Exception("Quá trình lưu văn bản thất bại.");
            }

            // Bước 2: Gọi AI Service xử lý Text để lấy mảng JSON
            $aiService = new AIService();
            $questions_array = $aiService->generateQuestions($document->content);

            // Kiểm tra list mảng json parse có hợp lệ không
            if (!$questions_array || !is_array($questions_array) || count($questions_array) == 0) {
                throw new Exception("Không thể parse cấu trúc JSON từ AI trả về hoặc gọi API thất bại. " .
                                    "Vui lòng kiểm tra API Key tại thư mục services/AIService.php");
            }

            // Bước 3: Insert Quiz vào CSDL, liên kết thông qua document_id
            $quiz = new Quiz($this->db);
            $quiz->document_id = $document->id;
            $quiz->user_id = $user_id;
            $quiz->title = $data['title'];

            if (!$quiz->create()) {
                throw new Exception("Quá trình lưu bài Test (Quiz log) thất bại.");
            }

            // Bước 4: Insert toàn bộ phần tử trong mảng AI trả về làm Question của Quiz
            $questionModel = new Question($this->db);
            foreach ($questions_array as $q) {
                $questionModel->quiz_id = $quiz->id;
                
                // Mặc định cần xử lý cẩn thận null pointer Exception, nhưng prompt đã cấu trúc JSON cứng.
                $questionModel->question_text = $q['question_text'] ?? 'N/A';
                $questionModel->option_a = $q['option_a'] ?? 'A';
                $questionModel->option_b = $q['option_b'] ?? 'B';
                $questionModel->option_c = $q['option_c'] ?? 'C';
                $questionModel->option_d = $q['option_d'] ?? 'D';
                $questionModel->correct_answer = $q['correct_answer'] ?? 'A';
                
                if (!$questionModel->create()) {
                    throw new Exception("Không thể lưu cụm Câu hỏi (Question set).");
                }
            }

            // Mọi thứ hoàn hảo --> Tiến hành Commit (Áp dụng các thay đổi insert DB)
            $this->db->commit();

            Response::json(201, "Tạo bài trắc nghiệm tự động thành công.", [
                "quiz_id" => $quiz->id,
                "quiz_title" => $quiz->title,
                "questions_generated" => count($questions_array)
            ]);

        } catch (Exception $e) {
            // Có lỗi ở 1 trong 4 bước --> Hủy bỏ (Undo) toàn bộ giao dịch Insert SQL đang chạy
            $this->db->rollBack();
            Response::json(500, "Lỗi quá trình (Transaction Error): " . $e->getMessage());
        }
    }
}
?>
