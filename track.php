<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json_data = file_get_contents("php://input");
    $request_data = json_decode($json_data, true);
    
    $link_id = (int)($request_data['link_id'] ?? $_POST['link_id'] ?? 0);

    if ($link_id > 0) {
        // تحديث عداد النقرات
        $stmt_update = $conn->prepare("UPDATE links SET clicks = clicks + 1 WHERE id = ?");
        $stmt_update->bind_param("i", $link_id);
        $stmt_update->execute();
        $stmt_update->close();

        // جلب الرابط الفعلي
        $stmt_select = $conn->prepare("SELECT url FROM links WHERE id = ? LIMIT 1");
        $stmt_select->bind_param("i", $link_id);
        $stmt_select->execute();
        $res = $stmt_select->get_result();
        
        if ($res->num_rows > 0) {
            $target = $res->fetch_assoc();
            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'target_url' => $target['url']
            ], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message_ar' => 'الرابط غير موجود', 'message_en' => 'Link not found'], JSON_UNESCAPED_UNICODE);
        }
        $stmt_select->close();
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message_ar' => 'معرف الرابط مفقود', 'message_en' => 'Missing link ID'], JSON_UNESCAPED_UNICODE);
    exit;
}
?>