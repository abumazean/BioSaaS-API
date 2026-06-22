<?php
// ترويسات السماح بالوصول (CORS Headers) للعامة
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, X-Requested-With");

// معالجة طلبات OPTIONS المبدئية
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../db.php';

// التأكد من أن الطلب هو GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // استقبال اسم المستخدم من الرابط (مثال: api/v1/profile.php?u=johndoe)
    $username = trim($_GET['u'] ?? '');

    if (empty($username)) {
        http_response_code(400); // Bad Request
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'الرابط غير صحيح أو اسم المستخدم مفقود.',
            'message_en' => 'Invalid link or missing username.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 1. البحث عن المستخدم (باستخدام الاستعلام المحضر للأمان)
    $stmt_user = $conn->prepare("SELECT id, username, name, plan, plan_expiry, bg_color, header_text, profile_img FROM users WHERE username = ? LIMIT 1");
    $stmt_user->bind_param("s", $username);
    $stmt_user->execute();
    $user_res = $stmt_user->get_result();
    
    if ($user_res->num_rows === 0) {
        http_response_code(404); // Not Found
        echo json_encode([
            'status' => 'error',
            'message_ar' => 'هذا البروفايل غير موجود.',
            'message_en' => 'This profile does not exist.'
        ], JSON_UNESCAPED_UNICODE);
        $stmt_user->close();
        exit;
    }
    
    $user = $user_res->fetch_assoc();
    $stmt_user->close();

    // 2. التحقق من صلاحية الباقة الاحترافية (Pro)
    $is_pro = false;
    if ($user['plan'] === 'pro' && (empty($user['plan_expiry']) || strtotime($user['plan_expiry']) > time())) {
        $is_pro = true;
    }

    // تجهيز متغيرات التصميم بناءً على حالة الباقة
    $bg_color = $is_pro ? ($user['bg_color'] ?? '#0f172a') : '#0f172a'; 
    $bio_text = $is_pro ? ($user['header_text'] ?? 'أهلاً بك في بروفايلي.') : 'أهلاً بك في بروفايلي.';
    
    $profile_img = '';
    if ($is_pro && !empty($user['profile_img'])) {
        $profile_img = $user['profile_img']; // افترض أن الرابط كامل أو يتم تجميعه هنا
    } else {
        $profile_img = 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=random&color=fff&size=200';
    }

    // 3. جلب روابط المستخدم
    $uid = $user['id'];
    $stmt_links = $conn->prepare("SELECT id, platform, url FROM links WHERE user_id = ? ORDER BY id DESC");
    $stmt_links->bind_param("i", $uid);
    $stmt_links->execute();
    $links_res = $stmt_links->get_result();

    $links_array = [];
    while ($link = $links_res->fetch_assoc()) {
        $links_array[] = [
            'id' => (int)$link['id'],
            'platform' => $link['platform'],
            'url' => $link['url']
        ];
    }
    $stmt_links->close();

    // 4. إرسال البيانات النهائية بصيغة JSON
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => [
            'profile' => [
                'name' => $user['name'],
                'username' => $user['username'],
                'is_pro' => $is_pro,
                'bg_color' => $bg_color,
                'bio_text' => $bio_text,
                'profile_img' => $profile_img,
                'show_branding' => !$is_pro // إذا لم يكن برو، التطبيق سيعرض حقوق المنصة
            ],
            'links' => $links_array
        ]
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