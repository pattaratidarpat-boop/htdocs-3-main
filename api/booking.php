<?php
header('Content-Type: application/json; charset=utf-8');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = ['https://patineer.co.th', 'https://www.patineer.co.th'];
if (in_array($origin, $allowed)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// รับ preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// รับข้อมูลจาก Vue
$data = json_decode(file_get_contents('php://input'), true);

$fullName = htmlspecialchars($data['fullName'] ?? '');
$phone    = htmlspecialchars($data['phone']    ?? '');
$email    = htmlspecialchars($data['email']    ?? '');
$course   = htmlspecialchars($data['course']   ?? '');
$price    = htmlspecialchars($data['price']    ?? '');

// ตรวจสอบข้อมูล
if (!$fullName || !$phone || !$email || !$course) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบถ้วน']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'รูปแบบอีเมลไม่ถูกต้อง']);
    exit;
}

// ── อีเมลที่รับการแจ้งเตือน ──────────────────────────────────
$to = 'pechyongyo@gmail.com'; // ← เปลี่ยนเป็นอีเมลที่ต้องการรับ

$subject = '=?UTF-8?B?' . base64_encode('แจ้งจองหลักสูตร: ' . $course) . '?=';

$body  = "มีการแจ้งจองหลักสูตรใหม่\n";
$body .= "================================\n";
$body .= "ชื่อ-นามสกุล : $fullName\n";
$body .= "เบอร์โทรศัพท์ : $phone\n";
$body .= "อีเมล        : $email\n";
$body .= "หลักสูตร     : $course\n";
$body .= "ราคา         : $price\n";
$body .= "================================\n";
$body .= "วันที่ส่ง: " . date('d/m/Y H:i:s') . "\n";

$headers  = "From: noreply@patineer.co.th\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

if (mail($to, $subject, $body, $headers)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'ส่งอีเมลไม่สำเร็จ กรุณาลองใหม่อีกครั้ง']);
}