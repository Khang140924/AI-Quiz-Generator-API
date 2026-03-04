<?php
// controllers/AuthController.php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/JwtHandler.php';

class AuthController {
    private $db;
    private $user;

    public function __construct() {
        // Khởi tạo Database và Model User ngay khi gọi Controller
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
    }

    /**
     * Xử lý API Đăng ký tài khoản
     */
    public function register($data) {
        // Validate dữ liệu đầu vào (Input validation)
        if (empty($data['username']) || empty($data['password'])) {
            Response::json(400, "Vui lòng cung cấp username và password đầy đủ.");
        }

        $this->user->username = $data['username'];
        $this->user->password = $data['password'];

        // Kiểm tra trùng lặp
        if ($this->user->usernameExists()) {
            Response::json(400, "Username (Tên đăng nhập) đã tồn tại trong hệ thống.");
        }

        // Lưu vào DB
        if ($this->user->create()) {
            Response::json(201, "Đăng ký tài khoản thành công.");
        } else {
            Response::json(500, "Có lỗi hệ thống xảy ra khi tạo tài khoản.");
        }
    }

    /**
     * Xử lý API Đăng nhập
     */
    public function login($data) {
        if (empty($data['username']) || empty($data['password'])) {
            Response::json(400, "Vui lòng cung cấp username và password đầy đủ.");
        }

        $this->user->username = $data['username'];
        // Lưu lại raw password client gửi đến
        $password_input = $data['password'];

        // Hàm usernameExists() đã gán chuỗi hash trong DB vào biến $this->user->password
        // Hàm password_verify() sẽ so sánh an toàn chuỗi gửi lên và chuỗi hash DB
        if ($this->user->usernameExists() && password_verify($password_input, $this->user->password)) {
            
            $jwtHandler = new JwtHandler();
            // Payload (Dữ liệu gửi theo token)
            $token = $jwtHandler->encode([
                "user_id" => $this->user->id,
                "username" => $this->user->username,
                "exp" => time() + (24 * 60 * 60) // Token hết hạn sau 24 giờ (Expiration time)
            ]);

            // Trả về Token cho Frontend/Client để đính kèm vào Authorization Header cho các request sau
            Response::json(200, "Đăng nhập thành công.", [
                "token" => $token,
                "user" => [
                    "id" => $this->user->id,
                    "username" => $this->user->username
                ]
            ]);
        } else {
            Response::json(401, "Username hoặc Password (Mật khẩu) không chính xác.");
        }
    }
}
?>
