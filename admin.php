<?php
// ترويسات السماح بالوصول (CORS Headers)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// معالجة طلبات OPTIONS المبدئية للأمان
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../db.php';

// 1. استخراج الـ Token من ترويسة الطلب
$headers = apache_request_headers();
$token = null;

if (isset($headers['Authorization'])) {
    if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message_ar' => 'غير مصرح بالدخول، يرجى إرسال رمز المصادقة.',
        'message_en' => 'Unauthorized, missing token.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. التحقق من صحة الـ Token وصلاحية المدير (Admin Check)
$stmt_auth = $conn->prepare("SELECT id, role, status FROM users WHERE api_token = ? LIMIT 1");
$stmt_auth->bind_param("s", $token);
$stmt_auth->execute();
$user_res = $stmt_auth->get_result()->fetch_assoc();
$stmt_auth->close();

if (!$user_res || $user_res['status'] == 0 || $user_res['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'status' => 'error',
        'message_ar' => 'غير مصرح لك بالوصول إلى هذه البيانات.',
        'message_en' => 'Forbidden, admin privileges required.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. معالجة طلب جلب قائمة المشتركين (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $users_q = $conn->query("SELECT id, username, name, email, plan, plan_expiry, status, role FROM users ORDER BY id DESC");
    
    $users_list = [];
    if ($users_q && $users_q->num_rows > 0) {
        while ($row = $users_q->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['status'] = (int)$row['status'];
            $users_list[] = $row;
        }
    }
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => $users_list
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 4. معالجة العمليات الإدارية (POST) - ترقية، حظر، فك حظر
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // استقبال البيانات سواء أُرسلت كـ JSON أو Form-Data
    $json_data = file_get_contents("php://input");
    $request_data = json_decode($json_data, true);
    
    $uid = (int)($request_data['uid'] ?? $_POST['uid'] ?? 0);
    $action = trim($request_data['action'] ?? $_POST['action'] ?? '');

    if ($uid <= 0 || empty($action)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'بيانات الطلب غير مكتملة.',
            'message_en' => 'Invalid request data.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // تنفيذ الإجراء بناءً على المتغير action
    if ($action === 'upgrade') {
        // تفعيل باقة برو الاحترافية لمدة سنة كاملة
        $stmt = $conn->prepare("UPDATE users SET plan='pro', plan_expiry=DATE_ADD(NOW(), INTERVAL 1 YEAR) WHERE id=?");
        $stmt->bind_param("i", $uid);
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message_ar' => 'تم تفعيل باقة المحترفين بنجاح لمدة سنة.',
                'message_en' => 'Pro plan activated successfully for one year.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } 
    
    elseif ($action === 'ban') {
        // حظر الحساب
        $stmt = $conn->prepare("UPDATE users SET status=0 WHERE id=?");
        $stmt->bind_param("i", $uid);
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message_ar' => 'تم حظر الحساب بنجاح.',
                'message_en' => 'Account banned successfully.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } 
    
    elseif ($action === 'unban') {
        // إلغاء الحظر
        $stmt = $conn->prepare("UPDATE users SET status=1 WHERE id=?");
        $stmt->bind_param("i", $uid);
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message_ar' => 'تم إلغاء حظر الحساب بنجاح.',
                'message_en' => 'Account unbanned successfully.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // في حال فشل الاستعلام أو عدم تطابق الإجراء
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message_ar' => 'فشلت العملية، يرجى التحقق من الخادم.',
        'message_en' => 'Operation failed, server error.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// في حال إرسال نوع طلب غير مدعوم
http_response_code(405);
echo json_encode([
    'status' => 'error',
    'message_ar' => 'طريقة الطلب غير مسموح بها.',
    'message_en' => 'Method Not Allowed.'
], JSON_UNESCAPED_UNICODE);
?>