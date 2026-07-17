<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$phone = trim($_POST['phone'] ?? '');

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
    exit();
}

$stmt = db()->prepare("SELECT id, phone_verified FROM users WHERE phone = ?");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with that phone number.']);
    exit();
}

if (!$user['phone_verified']) {
    echo json_encode(['success' => false, 'message' => 'Phone not verified. Please register first.']);
    exit();
}

try {
    $otp = client()->auth->sendCustomOtp($phone, 'Your reset code: {{code}}', length: 6, expiry: 10);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send code: ' . $e->getMessage()]);
    exit();
}

$hash = client()->auth->hash($otp['otp']);
db()->prepare("UPDATE users SET login_otp_hash = ?, login_otp_created_at = NOW() WHERE id = ?")
    ->execute([$hash, $user['id']]);

$_SESSION['reset_user_id'] = $user['id'];

echo json_encode(['success' => true, 'message' => 'Password reset code sent to your phone.']);
