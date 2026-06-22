<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // يمكن لاحقاً جلب هذه البيانات من قاعدة البيانات، لكن حالياً نرسلها كـ JSON منظم
    $packages = [
        [
            'id' => 'free',
            'name_ar' => 'البداية',
            'name_en' => 'Starter',
            'price' => 0,
            'currency_ar' => 'ر.س',
            'currency_en' => 'SAR',
            'features_ar' => ['إضافة رابطين فقط', 'قالب داكن'],
            'features_en' => ['Add 2 links only', 'Dark theme'],
            'is_popular' => false
        ],
        [
            'id' => 'pro',
            'name_ar' => 'المحترفين',
            'name_en' => 'Professional',
            'price' => 100,
            'duration_ar' => 'سنة',
            'duration_en' => 'Year',
            'currency_ar' => 'ر.س',
            'currency_en' => 'SAR',
            'features_ar' => ['روابط مفتوحة', 'تخصيص الألوان', 'إزالة العلامة المائية'],
            'features_en' => ['Unlimited links', 'Custom colors', 'Remove watermark'],
            'is_popular' => true
        ]
    ];

    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'data' => $packages
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message_ar' => 'غير مسموح', 'message_en' => 'Not Allowed'], JSON_UNESCAPED_UNICODE);
?>