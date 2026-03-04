<?php
// models/Question.php

class Question {
    private $conn;
    private $table_name = "questions";

    public $id;
    public $quiz_id;
    public $question_text;
    public $option_a;
    public $option_b;
    public $option_c;
    public $option_d;
    public $correct_answer;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Tạo một câu hỏi thuộc về Quiz
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET quiz_id = :quiz_id, question_text = :question_text, 
                      option_a = :option_a, option_b = :option_b, 
                      option_c = :option_c, option_d = :option_d, 
                      correct_answer = :correct_answer";
        
        $stmt = $this->conn->prepare($query);

        // Binding (Gắn dữ liệu)
        $stmt->bindParam(':quiz_id', $this->quiz_id);
        $stmt->bindParam(':question_text', $this->question_text);
        $stmt->bindParam(':option_a', $this->option_a);
        $stmt->bindParam(':option_b', $this->option_b);
        $stmt->bindParam(':option_c', $this->option_c);
        $stmt->bindParam(':option_d', $this->option_d);
        $stmt->bindParam(':correct_answer', $this->correct_answer);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * Lấy toàn bộ câu hỏi của một bài Quiz theo quiz_id
     */
    public function getQuestionsByQuiz($quiz_id) {
        $query = "SELECT id, question_text, option_a, option_b, option_c, option_d, correct_answer 
                  FROM " . $this->table_name . " 
                  WHERE quiz_id = ?";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $quiz_id);
        $stmt->execute();

        return $stmt;
    }
}
?>
