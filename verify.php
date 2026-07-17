<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$phone = $_SESSION['pending_phone'] ?? '';
$code  = trim($_POST['code'] ?? '');

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'No pending registration. Please register first.']);
    exit();
}

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter the verification code.']);
    exit();
}

$stmt = db()->prepare("SELECT id, reg_otp_hash, reg_otp_created_at FROM users WHERE phone = ?");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit();
}

$result = client()->auth->verifyWithExpiry($code, $user['reg_otp_hash'], $user['reg_otp_created_at'], expiryMinutes: 10);

if ($result['valid']) {
    db()->prepare("UPDATE users SET phone_verified = 1, reg_otp_hash = NULL, reg_otp_created_at = NULL WHERE id = ?")
        ->execute([$user['id']]);

    unset($_SESSION['pending_phone']);
    echo json_encode(['success' => true, 'message' => 'Phone verified! You can now log in.']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
