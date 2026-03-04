<?php
// config/Database.php

class Database {
    // Các thông số cấu hình cơ bản (Database Credentials)
    private $host = "localhost";
    private $db_name = "ai_quiz_generator";
    private $username = "root";
    private $password = ""; // Thường ở local XAMPP/WAMP mật khẩu sẽ để trống
    public $conn;

    // Phương thức thiết lập kết nối (Connection Method)
    public function getConnection() {
        $this->conn = null;

        try {
            // Khởi tạo đối tượng PDO (PHP Data Objects) để kết nối MySQL
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                $this->username, 
                $this->password
            );
            
            // Đảm bảo hỗ trợ tiếng Việt có dấu tốt nhất
            $this->conn->exec("set names utf8mb4");
            
            // Cấu hình PDO: Báo lỗi dưới dạng Exceptions (Ngoại lệ) để dễ code Try/Catch
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Mặc định trả về dữ liệu query dưới dạng mảng liên hợp (Associative Array)
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
        } catch(PDOException $exception) {
            // Bắt lỗi nếu không kết nối được database
            // Trong thực tế production, ta nên log lỗi này ra file thay vì in trực tiếp ra màn hình
            echo "Database Connection Error: " . $exception->getMessage();
            exit();
        }

        return $this->conn;
    }
}
?>
