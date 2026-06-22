<?php
// ترويسات السماح بالوصول (CORS Headers)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// معالجة طلبات OPTIONS المبدئية للأمان
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // استقبال البيانات المرسلة بصيغة JSON من تطبيق الموبايل
    $json_data = file_get_contents("php://input");
    $request_data = json_decode($json_data, true);
    
    // دعم استقبال البيانات بأكثر من طريقة
    $username = $request_data['username'] ?? $_POST['username'] ?? '';
    $password = $request_data['password'] ?? $_POST['password'] ?? '';

    // التحقق من أن الحقول غير فارغة
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'يرجى إدخال اسم المستخدم وكلمة المرور.',
            'message_en' => 'Please enter username and password.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $username = mysqli_real_escape_string($conn, $username);
    
    // البحث عن المستخدم
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password'])) {
        
        // التحقق من حالة الحظر
        if ($user['status'] == 0) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message_ar' => 'عذراً، هذا الحساب محظور حالياً.',
                'message_en' => 'Sorry, this account is currently banned.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // توليد رمز مصادقة فريد (Token) عالي الأمان
        $api_token = bin2hex(random_bytes(32));
        
        // حفظ الرمز في قاعدة البيانات
        $update_token = $conn->prepare("UPDATE users SET api_token = ? WHERE id = ?");
        $update_token->bind_param("si", $api_token, $user['id']);
        $update_token->execute();

        // إرجاع استجابة النجاح مع بيانات المستخدم والتوكن
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message_ar' => 'تم تسجيل الدخول بنجاح.',
            'message_en' => 'Logged in successfully.',
            'data' => [
                'token' => $api_token,
                'user' => [
                    'id' => (int)$user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                    'plan' => $user['plan'] ?? 'free'
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
        
    } else {
        // خطأ في بيانات الدخول
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'خطأ في اسم المستخدم أو كلمة المرور.',
            'message_en' => 'Invalid username or password.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// في حال إرسال طلب غير POST
http_response_code(405);
echo json_encode([
    'status' => 'error', 
    'message_ar' => 'طريقة الطلب غير مسموح بها.',
    'message_en' => 'Method Not Allowed.'
], JSON_UNESCAPED_UNICODE);
?>