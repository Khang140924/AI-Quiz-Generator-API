<?php
// models/Quiz.php

class Quiz {
    private $conn;
    private $table_name = "quizzes";

    public $id;
    public $document_id;
    public $user_id;
    public $title;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Tạo mới một đối tượng Quiz (Sau khi AI trả data list question về)
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " SET document_id = :document_id, user_id = :user_id, title = :title";
        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));

        $stmt->bindParam(':document_id', $this->document_id);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':title', $this->title);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Lấy danh sách bài Quiz của user
     */
    public function getUserQuizzes() {
        $query = "SELECT q.id, q.title, q.created_at, d.content as document_preview 
                  FROM " . $this->table_name . " q
                  JOIN documents d ON q.document_id = d.id 
                  WHERE q.user_id = ? ORDER BY q.created_at DESC";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();

        return $stmt;
    }
}
?>
