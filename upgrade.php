<?php
// ترويسات السماح بالوصول (CORS Headers)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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
        'message_ar' => 'غير مصرح بالدخول، يرجى تسجيل الدخول أولاً.',
        'message_en' => 'Unauthorized, missing token.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. التحقق من صحة الـ Token وحالة المستخدم في قاعدة البيانات
$stmt_auth = $conn->prepare("SELECT id, status, plan FROM users WHERE api_token = ? LIMIT 1");
$stmt_auth->bind_param("s", $token);
$stmt_auth->execute();
$user_res = $stmt_auth->get_result()->fetch_assoc();
$stmt_auth->close();

if (!$user_res || $user_res['status'] == 0) {
    http_response_code(403);
    echo json_encode([
        'status' => 'error',
        'message_ar' => 'حسابك غير نشط أو محظور.',
        'message_en' => 'Your account is inactive or banned.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. معالجة طلب جلب تفاصيل الترقية (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // يمكنك لاحقاً جلب هذه البيانات من جدول "الإعدادات" في قاعدة البيانات لتكون ديناميكية 100%
    $upgrade_details = [
        'plan_name_ar' => 'الباقة السنوية الاحترافية (Pro)',
        'plan_name_en' => 'Annual Professional Plan (Pro)',
        'price' => 100,
        'currency_ar' => 'ريال سعودي',
        'currency_en' => 'SAR',
        'bank_details' => [
            'account_name' => 'BioSaaS Support',
            'iban' => 'SA12345678901234567890'
        ],
        'instructions_ar' => 'بعد التحويل، يرجى إرسال صورة التحويل لخدمة العملاء على الواتساب لتفعيل حسابك فوراً.',
        'instructions_en' => 'After the transfer, please send the transfer receipt to customer service via WhatsApp for immediate activation.',
        'whatsapp_url' => 'https://wa.me/9665xxxxxxxx',
        'user_current_plan' => $user_res['plan'] // إرسال خطة المستخدم الحالية ليعرف التطبيق إذا كان يحتاج للترقية أصلاً
    ];
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => $upgrade_details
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