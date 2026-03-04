<?php
// index.php : Front Controller xử lý mọi Request

// Tính năng hiển thị lỗi trong quá trình Developer tự test
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Headers cho phép Cross-Origin (CORS) để gọi API từ các domain khác (như React/Vue)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Preflight request CORS (Phương thức OPTIONS) luôn trả về 200
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/utils/Response.php';

// Logic lấy URL Endpoint chính xác bất kể project nằm ở thư mục cấp mấy trên XAMPP
// URL ban đầu có thể chứa %20 (khoảng trắng) nên cần urldecode
$requestUri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$scriptName = dirname($_SERVER['SCRIPT_NAME']); // VD: /AI Quiz Generator API

// Loại bỏ base path (thư mục gốc) ra khỏi URI để lấy thư mục API thực sự
if ($scriptName !== '/' && strpos($requestUri, $scriptName) === 0) {
    $path = substr($requestUri, strlen($scriptName));
} else {
    $path = $requestUri;
}

// Nếu URL có dạng /index.php/api/... thì cắt bỏ chữ /index.php
if (strpos($path, '/index.php') === 0) {
    $path = substr($path, strlen('/index.php'));
}

$path = '/' . ltrim($path, '/'); // Luôn đảm bảo route bắt đầu bằng dấu /

// Lấy phương thức HTTP (Method)
$method = $_SERVER['REQUEST_METHOD'];

// Lấy dữ liệu gửi lên (Thân payload API JSON)
$input_data = json_decode(file_get_contents('php://input'), true);
if (!$input_data) {
    $input_data = $_POST; // Trường hợp client gửi Form URL-Encoded
}

// === BỘ ĐỊNH TUYẾN (ROUTER) ĐƠN GIẢN ===
switch ($path) {
    
    // API Route: Đăng ký
    case '/api/register':
        if ($method === 'POST') {
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            $controller->register($input_data);
        } else {
            Response::json(405, "Method Not Allowed (Phương thức không hợp lệ).");
        }
        break;

    // API Route: Đăng nhập
    case '/api/login':
        if ($method === 'POST') {
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            $controller->login($input_data);
        } else {
            Response::json(405, "Method Not Allowed.");
        }
        break;

    // API Route: Tạo bài trắc nghiệm AI từ văn bản (Yêu cầu Đăng nhập Bearer Token)
    case '/api/document/generate':
        if ($method === 'POST') {
            require_once __DIR__ . '/middlewares/AuthMiddleware.php';
            require_once __DIR__ . '/controllers/DocumentController.php';
            
            // Middleware xác thực JWT token, lấy ra payload (chứa user_id)
            $user_payload = AuthMiddleware::authenticate();
            
            $controller = new DocumentController();
            // Gửi user_id và nội dung Input vào Controller
            $controller->generateQuiz($user_payload['user_id'], $input_data);
        } else {
            Response::json(405, "Method Not Allowed.");
        }
        break;

    // API Route: Lấy danh sách bài Test của User
    case '/api/quizzes':
        if ($method === 'GET') {
            require_once __DIR__ . '/middlewares/AuthMiddleware.php';
            require_once __DIR__ . '/controllers/QuizController.php';
            
            $user_payload = AuthMiddleware::authenticate();
            
            $controller = new QuizController();
            $controller->getUserQuizzes($user_payload['user_id']);
        } else {
            Response::json(405, "Method Not Allowed.");
        }
        break;

    // API Route: Lấy chi tiết dữ liệu 1 Bài Quiz (Dùng tham số URL /api/quiz?id=xxxx)
    case '/api/quiz':
        if ($method === 'GET') {
            require_once __DIR__ . '/middlewares/AuthMiddleware.php';
            require_once __DIR__ . '/controllers/QuizController.php';
            
            $user_payload = AuthMiddleware::authenticate();
            
            // Lấy ID từ tham số Query String GET
            $quiz_id = $_GET['id'] ?? null;

            if (!$quiz_id) {
                Response::json(400, "Missing Parameter: Thiếu tham số ID bài Quiz (?id=...).");
            }

            $controller = new QuizController();
            $controller->getQuizDetails($user_payload['user_id'], $quiz_id);
        } else {
            Response::json(405, "Method Not Allowed.");
        }
        break;
    // Mặc định (Default 404)
    default:
        Response::json(404, "Endpoint Not Found (Đường dẫn không tồn tại).");
        break;
}
?>
