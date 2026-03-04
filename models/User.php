<?php
// models/User.php

class User {
    private $conn;
    private $table_name = "users";

    // Phản ánh các cột trong Database (Properties mapping db columns)
    public $id;
    public $username;
    public $password; 

    // Constructor (Hàm khởi tạo) nhận vào kết nối PDO
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Kiểm tra xem Username đã tồn tại trong DB chưa.
     * Đồng thời lấy thông tin id và password hash để verify khi Login.
     */
    public function usernameExists() {
        // Sử dụng câu lệnh chuẩn bị trước (Prepared Statement) với dấu '?' để chống SQL Injection
        $query = "SELECT id, password FROM " . $this->table_name . " WHERE username = ? LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->username);
        $stmt->execute();

        // Nếu có dòng trả về (Row count > 0)
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->password = $row['password']; // Lưu tạm chuỗi hash vào biến để kiểm tra sau
            return true;
        }
        return false;
    }

    /**
     * Tạo tài khoản mới (Register user)
     */
    public function create() {
        // Prepared Statement với parameter định danh (:username)
        $query = "INSERT INTO " . $this->table_name . " SET username = :username, password = :password";
        $stmt = $this->conn->prepare($query);

        // Data Sanitization (Làm sạch dữ liệu đầu vào)
        $this->username = htmlspecialchars(strip_tags($this->username));
        
        // Hashing password (Băm mật khẩu) bằng giải thuật mặc định mạnh nhất của PHP (Bcrypt/Argon2)
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        // Bind data (Gắn dữ liệu vào câu lệnh SQL)
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':password', $hashed_password);

        // Thực thi query
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
