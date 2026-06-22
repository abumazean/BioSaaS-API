<?php
// ترويسات السماح بالوصول (CORS Headers)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// معالجة طلبات OPTIONS المبدئية
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // استقبال البيانات المرسلة بصيغة JSON 
    $json_data = file_get_contents("php://input");
    $request_data = json_decode($json_data, true);
    
    // دعم الاستقبال كـ JSON أو Form-Data
    $username = trim($request_data['username'] ?? $_POST['username'] ?? '');
    $name = trim($request_data['name'] ?? $_POST['name'] ?? '');
    $email = trim($request_data['email'] ?? $_POST['email'] ?? '');
    $password = $request_data['password'] ?? $_POST['password'] ?? '';

    // 1. التحقق من أن الحقول الأساسية غير فارغة
    if (empty($username) || empty($name) || empty($email) || empty($password)) {
        http_response_code(400); // Bad Request
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'جميع الحقول مطلوبة.',
            'message_en' => 'All fields are required.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. التحقق من عدم وجود المستخدم أو الإيميل مسبقاً (باستخدام Prepared Statements للأمان)
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        http_response_code(409); // Conflict
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل.',
            'message_en' => 'Username or email already exists.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $stmt_check->close();

    // 3. تجهيز البيانات للإدخال
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $recovery_code = (string) rand(100000, 999999);
    $api_token = bin2hex(random_bytes(32)); // توليد التوكن مباشرة

    // 4. إدخال المستخدم الجديد في قاعدة البيانات
    $stmt_insert = $conn->prepare("INSERT INTO users (username, name, email, password, recovery_code, api_token, status, plan) VALUES (?, ?, ?, ?, ?, ?, 1, 'free')");
    $stmt_insert->bind_param("ssssss", $username, $name, $email, $hashed_password, $recovery_code, $api_token);
    
    if ($stmt_insert->execute()) {
        $new_user_id = $stmt_insert->insert_id;
        
        // إرجاع رد النجاح مع بيانات المستخدم والتوكن ليتم تسجيل دخوله فوراً بالتطبيق
        http_response_code(201); // Created
        echo json_encode([
            'status' => 'success',
            'message_ar' => 'تم إنشاء الحساب بنجاح.',
            'message_en' => 'Account created successfully.',
            'data' => [
                'token' => $api_token,
                'user' => [
                    'id' => $new_user_id,
                    'username' => $username,
                    'name' => $name,
                    'email' => $email,
                    'plan' => 'free',
                    'role' => 'user' // نفترض أن المسجل الجديد هو مستخدم عادي
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'حدث خطأ داخلي أثناء إنشاء الحساب، يرجى المحاولة لاحقاً.',
            'message_en' => 'Internal error occurred while creating the account, please try again.'
        ], JSON_UNESCAPED_UNICODE);
    }
    $stmt_insert->close();
    exit;
}

// في حال إرسال طلب غير POST
http_response_code(405);
echo json_encode([
    'status' => 'error', 
    'message_ar' => 'طريقة الطلب غير مسموح بها.',
    'message_en' => 'Method Not Allowed.'
], JSON_UNESCAPED_UNICODE);
?>