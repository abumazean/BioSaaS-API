<?php
session_start();
error_reporting(0); // إيقاف الأخطاء لمنع كسر استجابات الـ AJAX

// --- [ 1. إعدادات الاتصال بقاعدة البيانات ] ---
$host = "localhost"; 
$user = "u812468396_link_db"; 
$pass = "Mohammed226@"; 
$db   = "u812468396_link_db"; 

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("فشل الاتصال بقاعدة البيانات.");
}

// دعم اللغة العربية بشكل كامل
mysqli_set_charset($conn, "utf8mb4");

// --- [ 2. الدوال المركزية للنظام ] ---

// دالة ذكية للتعرف على المنصة وإرجاع الأيقونة واللون المناسب
function getSmartStyle($platform) {
    $p = mb_strtolower(trim($platform), 'UTF-8');
    
    $map = [
        'facebook'  => ['icon' => 'fab fa-facebook', 'color' => '#1877F2', 'keys' => ['فيسبوك', 'فيس']],
        'youtube'   => ['icon' => 'fab fa-youtube', 'color' => '#FF0000', 'keys' => ['يوتيوب', 'يوتوب']],
        'instagram' => ['icon' => 'fab fa-instagram', 'color' => '#E4405F', 'keys' => ['انستقرام', 'انستا']],
        'whatsapp'  => ['icon' => 'fab fa-whatsapp', 'color' => '#25D366', 'keys' => ['واتساب', 'واتس']],
        'twitter'   => ['icon' => 'fab fa-x-twitter', 'color' => '#000000', 'keys' => ['تويتر', 'اكس', 'x']],
        'tiktok'    => ['icon' => 'fab fa-tiktok', 'color' => '#000000', 'keys' => ['تيك', 'تكتوك']],
        'snapchat'  => ['icon' => 'fab fa-snapchat', 'color' => '#FFFC00', 'keys' => ['سناب']],
        'telegram'  => ['icon' => 'fab fa-telegram', 'color' => '#26A5E4', 'keys' => ['تيليجرام', 'تلجرام']],
        'linkedin'  => ['icon' => 'fab fa-linkedin', 'color' => '#0A66C2', 'keys' => ['لينكد']],
        'github'    => ['icon' => 'fab fa-github', 'color' => '#333333', 'keys' => ['جيت هاب', 'مستودع']],
        'portfolio' => ['icon' => 'fa fa-briefcase', 'color' => '#0f172a', 'keys' => ['أعمالي', 'معرض', 'بورتفوليو']]
    ];

    foreach ($map as $key => $data) {
        if (strpos($p, $key) !== false) return $data;
        foreach ($data['keys'] as $k) {
            if (strpos($p, $k) !== false) return $data;
        }
    }
    return ['icon' => 'fa fa-link', 'color' => '#4361ee']; // التصميم الافتراضي
}

// دالة تنظيف المدخلات (للحماية من XSS)
function e($str) { 
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8'); 
}
