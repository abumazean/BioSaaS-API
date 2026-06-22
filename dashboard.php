<?php
// ترويسات السماح بالوصول (CORS)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../db.php';

// 1. التحقق من الهوية (Token Auth)
$headers = apache_request_headers();
$token = null;

if (isset($headers['Authorization'])) {
    if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message_ar' => 'غير مصرح بالدخول.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt_auth = $conn->prepare("SELECT * FROM users WHERE api_token = ? LIMIT 1");
$stmt_auth->bind_param("s", $token);
$stmt_auth->execute();
$user = $stmt_auth->get_result()->fetch_assoc();
$stmt_auth->close();

if (!$user || $user['status'] == 0) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message_ar' => 'حسابك غير نشط أو التوكن غير صالح.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$uid = (int)$user['id'];

// 2. التحقق من الباقة (Pro Status)
$is_pro = false;
if ($user['plan'] === 'pro' && (empty($user['plan_expiry']) || strtotime($user['plan_expiry']) > time())) {
    $is_pro = true;
}
$link_limit = $is_pro ? 9999 : 2; 

// ==========================================
// 3. معالجة طلب جلب البيانات (GET Request)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $links_q = $conn->prepare("SELECT id, platform, url, clicks FROM links WHERE user_id = ? ORDER BY id DESC");
    $links_q->bind_param("i", $uid);
    $links_q->execute();
    $res = $links_q->get_result();
    
    $links_array = [];
    while ($row = $res->fetch_assoc()) {
        $links_array[] = [
            'id' => (int)$row['id'],
            'platform' => $row['platform'],
            'url' => $row['url'],
            'clicks' => (int)$row['clicks']
        ];
    }
    $links_q->close();

    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => [
            'user' => [
                'name' => $user['name'],
                'username' => $user['username'],
                'is_pro' => $is_pro,
                'role' => $user['role'],
                'profile_img' => $user['profile_img'],
                'bg_color' => $user['bg_color'] ?? '#0f172a',
                'bio' => $user['header_text']
            ],
            'links' => $links_array,
            'stats' => [
                'current_links_count' => count($links_array),
                'link_limit' => $is_pro ? 'unlimited' : $link_limit
            ]
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================
// 4. معالجة العمليات (POST Request)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json_data = file_get_contents("php://input");
    $request_data = json_decode($json_data, true);
    $action = $request_data['action'] ?? $_POST['action'] ?? '';

    // -- أ. إضافة رابط جديد --
    if ($action === 'save_link') {
        $count_q = $conn->query("SELECT COUNT(*) c FROM links WHERE user_id=$uid");
        $current_links = $count_q->fetch_assoc()['c'];

        if ($current_links >= $link_limit) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message_ar' => 'عذراً! الباقة المجانية تسمح برابطين فقط. قم بالترقية.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $platform = trim($request_data['platform'] ?? $_POST['platform'] ?? '');
        $url = trim($request_data['url'] ?? $_POST['url'] ?? '');

        if (empty($platform) || empty($url)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message_ar' => 'الرجاء تعبئة جميع الحقول.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
            $url = "https://" . $url;
        }

        $stmt = $conn->prepare("INSERT INTO links (user_id, platform, url) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $uid, $platform, $url);
        
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(['status' => 'success', 'message_ar' => 'تم إضافة الرابط بنجاح.'], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message_ar' => 'خطأ في قاعدة البيانات.'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit;
    }

    // -- ب. حذف رابط --
    if ($action === 'delete_link') {
        $link_id = (int)($request_data['id'] ?? $_POST['id'] ?? 0);
        
        $stmt = $conn->prepare("DELETE FROM links WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $link_id, $uid);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message_ar' => 'تم الحذف بنجاح.'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit;
    }

    // -- ج. تحديث المظهر --
    if ($action === 'update_appearance') {
        if (!$is_pro) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message_ar' => 'هذه الخاصية متاحة للمحترفين فقط.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $profile_img = trim($request_data['profile_img'] ?? $_POST['profile_img'] ?? '');
        $bg_color = trim($request_data['bg_color'] ?? $_POST['bg_color'] ?? '#0f172a');
        $bio = trim($request_data['bio'] ?? $_POST['bio'] ?? '');
        
        $stmt = $conn->prepare("UPDATE users SET profile_img = ?, bg_color = ?, header_text = ? WHERE id = ?");
        $stmt->bind_param("sssi", $profile_img, $bg_color, $bio, $uid);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message_ar' => 'تم تحديث المظهر بنجاح.'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit;
    }

    // -- د. تحديث الإعدادات (الحساب) --
    if ($action === 'update_settings') {
        $name = trim($request_data['name'] ?? $_POST['name'] ?? '');
        $password = trim($request_data['password'] ?? $_POST['password'] ?? '');
        
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message_ar' => 'اسم الصفحة مطلوب.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!empty($password)) {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET name = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $hashed_pass, $uid);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $uid);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message_ar' => 'تم تحديث الإعدادات.'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit;
    }

    // إذا لم يتطابق الـ Action مع أي شيء
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message_ar' => 'إجراء غير معروف.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// في حال إرسال نوع طلب غير GET أو POST
http_response_code(405);
echo json_encode(['status' => 'error', 'message_ar' => 'طريقة الطلب غير مسموح بها.'], JSON_UNESCAPED_UNICODE);
?>