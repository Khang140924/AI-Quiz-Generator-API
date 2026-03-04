<?php
// controllers/QuizController.php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../models/Question.php';
require_once __DIR__ . '/../utils/Response.php';

class QuizController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /**
     * API: Lấy danh sách toàn bộ Quizzes của một User
     */
    public function getUserQuizzes($user_id) {
        $quizModel = new Quiz($this->db);
        $quizModel->user_id = $user_id;
        
        // Gọi phương thức từ Model
        $stmt = $quizModel->getUserQuizzes();
        
        // Fetch tất cả records thành một mảng
        $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::json(200, "Lấy danh sách bài trắc nghiệm thành công.", $quizzes);
    }

    /**
     * API: Lấy chi tiết các câu hỏi (Questions) thuộc về một Quiz (Bài kiểm tra)
     */
    public function getQuizDetails($user_id, $quiz_id) {
        $questionModel = new Question($this->db);
        $stmt = $questionModel->getQuestionsByQuiz($quiz_id);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($questions) > 0) {
            Response::json(200, "Lấy chi tiết câu hỏi thành công.", $questions);
        } else {
            Response::json(404, "Không tìm thấy Bài Quiz này hoặc nó chưa có dữ liệu câu hỏi.");
        }
    }
}
?>
