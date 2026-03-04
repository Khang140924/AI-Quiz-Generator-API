<?php
// models/Document.php

class Document {
    private $conn;
    private $table_name = "documents";

    public $id;
    public $user_id;
    public $content;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Tạo mới một Document (Lưu văn bản thô)
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " SET user_id = :user_id, content = :content";
        $stmt = $this->conn->prepare($query);

        // Sanitize (Làm sạch) chống XSS tuy nhiên Text raw có thể cần giữ một số format nhất định
        // HTML entities bảo vệ để lưu vào CSDL an toàn
        $this->content = htmlspecialchars(strip_tags($this->content));

        // Binding (Gắn biến)
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':content', $this->content);

        if ($stmt->execute()) {
            // Lấy id của Document vừa được insert thành công
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Lấy danh sách Documents của một User (Lịch sử nộp file)
     */
    public function getByUserId($user_id) {
        $query = "SELECT id, content, created_at FROM " . $this->table_name . " WHERE user_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();
        
        return $stmt;
    }
}
?>
